<?php
/**
 * Test d'intégration de la colonne « Stock réel après mvt » de la liste des mouvements (RM3617)
 * sur une base Dolibarr réelle. LECTURE SEULE : aucune écriture en base.
 *
 * Usage : php7.4 test/functional/stock_movement_history_test.php (depuis n'importe où)
 * Code de sortie 0 si tout passe.
 */

$script_file = basename(__FILE__);
// Le chargeur mmicommon cherche master.inc.php relativement au cwd : se placer à la racine du module
chdir(__DIR__.'/../..');
require_once __DIR__.'/../../master_load.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/hookmanager.class.php';
dol_include_once('custom/mmiproduct/class/actions_mmiproduct.class.php');

global $db, $conf;

$fail = 0;
$n = 0;
function check($label, $cond, $detail = '')
{
	global $fail, $n;
	$n++;
	echo ($cond ? 'ok   ' : 'FAIL ').$label.(!$cond && $detail !== '' ? ' — '.$detail : '')."\n";
	if (!$cond)
		$fail++;
}
function rows($sql)
{
	global $db;
	$res = $db->query($sql);
	$out = [];
	while ($o = $db->fetch_object($res))
		$out[] = $o;
	return $out;
}
$H = 'MMI_Stock_Movement_History';

// 1. Cohérence globale : pour chaque couple produit × entrepôt dont le stock est tenu,
//    le stock après le dernier mouvement = llx_product_stock.reel
$couples = rows('SELECT ps.fk_product, ps.fk_entrepot, ps.reel, SUM(m.value) s FROM '.MAIN_DB_PREFIX.'product_stock ps'
	.' JOIN '.MAIN_DB_PREFIX.'stock_mouvement m ON m.fk_product = ps.fk_product AND m.fk_entrepot = ps.fk_entrepot'
	.' GROUP BY ps.fk_product, ps.fk_entrepot, ps.reel HAVING ABS(ps.reel - SUM(m.value)) < 0.0001 ORDER BY COUNT(*) DESC LIMIT 50');
$bad = [];
foreach ($couples as $c) {
	$h = $H::forProductWarehouse($db, $c->fk_product, $c->fk_entrepot);
	$last = rows('SELECT rowid FROM '.MAIN_DB_PREFIX.'stock_mouvement WHERE fk_product = '.((int) $c->fk_product).' AND fk_entrepot = '.((int) $c->fk_entrepot).' ORDER BY datem DESC, rowid DESC LIMIT 1');
	if (abs($h[$last[0]->rowid]['stock'] - $c->reel) > 0.0001)
		$bad[] = $c->fk_product.'/'.$c->fk_entrepot;
}
check('50 couples les plus mouvementés : stock après dernier mvt = stock réel', count($couples) > 0 && !$bad, implode(', ', $bad));

// 2. Produit du ticket (3652, géré par lots) s'il existe dans la base
$p = rows('SELECT p.rowid, p.tobatch, ps.fk_entrepot, ps.reel FROM '.MAIN_DB_PREFIX.'product p JOIN '.MAIN_DB_PREFIX.'product_stock ps ON ps.fk_product = p.rowid WHERE p.rowid = 3652 LIMIT 1');
if ($p) {
	$p = $p[0];
	$mv = rows('SELECT rowid, datem, value, batch FROM '.MAIN_DB_PREFIX.'stock_mouvement WHERE fk_product = 3652 AND fk_entrepot = '.((int) $p->fk_entrepot).' ORDER BY datem, rowid');
	$h = $H::forProductWarehouse($db, 3652, $p->fk_entrepot);
	$end = end($mv);
	check('3652 : stock après dernier mvt = stock réel ('.$p->reel.')', abs($h[$end->rowid]['stock'] - $p->reel) < 0.0001);
	// Aucune « remise à zéro » : à chaque réception d'un lot neuf, stock = stock précédent + quantité reçue
	$prev = 0;
	$seen = [];
	$resets = 0;
	foreach ($mv as $m) {
		if (!isset($seen[$m->batch]) && $m->value > 0 && abs($h[$m->rowid]['stock'] - ($prev + $m->value)) > 0.0001)
			$resets++;
		$seen[$m->batch] = 1;
		$prev = $h[$m->rowid]['stock'];
	}
	check('3652 : réception d\'un nouveau lot = stock précédent + quantité (pas de remise à zéro)', $resets === 0 && count($seen) > 1, $resets.' écart(s)');

	// 3. Rendu du hook, dans l'ordre d'affichage DESC et sur une « page 2 » (lignes 21 à 40)
	$conf->global->MMIPRODUCT_STOCKMOVEMENTLIST_STOCK = 1;
	$actions = new ActionsMMIProduct($db);
	$hm = new HookManager($db);
	$desc = array_reverse($mv);
	$ok = true;
	foreach (array_slice($desc, 20, 20) as $m) {
		$obj = (object) ['mid' => $m->rowid, 'rowid' => 3652, 'entrepot_id' => $p->fk_entrepot, 'batch' => $m->batch, 'tobatch' => $p->tobatch, 'qty' => $m->value];
		$params = ['context' => 'stockmovementlist', 'currentcontext' => 'stockmovementlist', 'obj' => $obj];
		$action = '';
		$actions->printFieldListValue($params, $obj, $action, $hm);
		$expected = '<td class="right nowraponall">'.$H::format($h[$m->rowid]['stock']).' ';
		if (strpos($actions->resprints, $expected) !== 0 || strpos($actions->resprints, '(lot '.$m->batch.' : '.$H::format($h[$m->rowid]['batch_stock']).')') === false) {
			$ok = false;
			echo '     '.$m->rowid.' → '.$actions->resprints."\n";
		}
	}
	check('hook : page 2 en tri DESC → valeurs de l\'historique complet + stock du lot', $ok);
	$actions->printFieldListTitle($params, $obj, $action, $hm);
	check('hook : libellé « Stock réel après mvt »', strpos($actions->resprints, 'Stock réel après mvt') !== false);
} else {
	echo "skip produit 3652 absent de cette base\n";
}

// 4. Produit sans lot : pas de complément de lot
$nb = rows('SELECT m.rowid mid, m.fk_product, m.fk_entrepot FROM '.MAIN_DB_PREFIX.'stock_mouvement m JOIN '.MAIN_DB_PREFIX.'product p ON p.rowid = m.fk_product WHERE p.tobatch = 0 ORDER BY m.rowid DESC LIMIT 1');
if ($nb) {
	$obj = (object) ['mid' => $nb[0]->mid, 'rowid' => $nb[0]->fk_product, 'entrepot_id' => $nb[0]->fk_entrepot, 'batch' => null, 'tobatch' => 0];
	$params = ['context' => 'stockmovementlist', 'currentcontext' => 'stockmovementlist', 'obj' => $obj];
	$action = '';
	$actions = new ActionsMMIProduct($db);
	$actions->printFieldListValue($params, $obj, $action, new HookManager($db));
	check('produit sans lot : valeur seule, sans complément', preg_match('#^<td class="right nowraponall">-?[0-9.]+</td>$#', $actions->resprints) === 1, $actions->resprints);
}

echo "\n$n tests, $fail échec(s)\n";
exit($fail ? 1 : 0);
