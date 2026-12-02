<?php
/**
 * Test d'intégration de l'alerte « passage en stock négatif » (RM3999) sur une base Dolibarr réelle.
 * Tout se passe dans une transaction ANNULÉE à la fin : aucune donnée ne reste.
 * Mails et synchro Presta coupés en mémoire pour la durée du script.
 *
 * Usage : php7.4 test/functional/stock_negative_alert_test.php (depuis n'importe où)
 * Code de sortie 0 si tout passe. NE PAS lancer en prod.
 */

chdir(__DIR__.'/../..');
require_once __DIR__.'/../../master_load.inc.php';

require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT.'/product/stock/class/mouvementstock.class.php';
require_once DOL_DOCUMENT_ROOT.'/custom/mmiproduct/class/mmiproduct_stock_negative.class.php';

global $db, $conf, $user;

$conf->global->MAIN_DISABLE_ALL_MAILS = 1;
$conf->global->MMIPRESTASYNC_SYNC = 0;
$conf->global->MMIPRODUCT_STOCK_COMPOSED_AUTO = 0;
$conf->global->STOCK_ALLOW_NEGATIVE_TRANSFER = 1;
$conf->global->MMIPRODUCT_STOCK_NEGATIVE_ALERT = 1;
$conf->global->MMIPRODUCT_STOCK_NEGATIVE_ALERT_EMAIL_TO = 'stock-test@example.invalid';

if (empty($user) || empty($user->id)) {
	$user = new User($db);
	$resql = $db->query('SELECT rowid FROM '.MAIN_DB_PREFIX.'user WHERE admin=1 AND statut=1 ORDER BY rowid LIMIT 1');
	$user->fetch($db->fetch_object($resql)->rowid);
	$user->getrights();
}

$fail = 0;
function check($label, $cond, $detail = '')
{
	global $fail;
	echo ($cond ? 'ok   ' : 'FAIL ').$label.(!$cond && $detail !== '' ? ' — '.$detail : '')."\n";
	if (!$cond)
		$fail++;
}
function product($ref, $tobatch = 0)
{
	global $db, $user;
	$p = new Product($db);
	$p->ref = $ref;
	$p->label = 'Test RM3999 '.$ref;
	$p->type = 0;
	$p->status = 1;
	$p->status_buy = 1;
	$p->status_batch = $tobatch;
	$id = $p->create($user);
	if ($id <= 0)
		die('product create failed: '.$p->error."\n");
	return $id;
}
/** Mouvement de stock signé, comme une expédition (-) ou une réception (+) */
function move($fk_product, $wh, $qty, $batch = '', $sellby = '')
{
	global $db, $user;
	$m = new MouvementStock($db);
	$m->origin_type = 'shipping';
	$m->origin_id = 999999;
	$r = $m->_create($user, $fk_product, $wh, $qty, $qty < 0 ? 1 : 0, 0, 'Test RM3999', '', '', '', $sellby, $batch);
	if ($r <= 0)
		die('movement failed: '.$m->error.' '.implode(',', $m->errors)."\n");
	return $r;
}
function queue()
{
	MMIProduct_StockNegative::__init();
	return MMIProduct_StockNegative::_instance()->pending();
}
function clear()
{
	MMIProduct_StockNegative::__init();
	MMIProduct_StockNegative::_instance()->clear();
}

// Unitaire : règle du passage
check('crosses_zero : 2 → -1', MMIProduct_StockNegative::crosses_zero(-3, -1));
check('crosses_zero : 0 → -1', MMIProduct_StockNegative::crosses_zero(-1, -1));
check('crosses_zero : déjà négatif -1 → -3 : non', !MMIProduct_StockNegative::crosses_zero(-2, -3));
check('crosses_zero : reste positif 5 → 2 : non', !MMIProduct_StockNegative::crosses_zero(-3, 2));
check('crosses_zero : entrée -3 → -1 : non', !MMIProduct_StockNegative::crosses_zero(2, -1));

$wh = (int) $db->fetch_object($db->query('SELECT rowid FROM '.MAIN_DB_PREFIX.'entrepot WHERE statut=1 ORDER BY rowid LIMIT 1'))->rowid;
$wh2 = (int) $db->fetch_object($db->query('SELECT rowid FROM '.MAIN_DB_PREFIX.'entrepot WHERE statut=1 AND rowid<>'.$wh.' ORDER BY rowid LIMIT 1'))->rowid;

$db->begin();
clear();
$suffix = dol_print_date(dol_now(), '%H%M%S');

// 1. Produit simple : 2 en stock, sortie de 3 → alerte ; nouvelle sortie → pas de nouvelle alerte
$a = product('RM3999A'.$suffix);
move($a, $wh, 2);
check('entrée : pas d\'alerte', count(queue()) === 0);
move($a, $wh, -3);
$q = queue();
check('2 → -1 : une alerte', count($q) === 1, json_encode($q));
check('alerte : stock avant/après', $q && $q[0]['before'] == 2 && $q[0]['after'] == -1 && $q[0]['fk_entrepot'] === $wh, json_encode($q));
move($a, $wh, -1);
check('déjà négatif (-1 → -2) : pas de nouvelle alerte', count(queue()) === 1);

// 2. Par entrepôt : le même produit passe négatif dans un autre entrepôt → alerte
move($a, $wh2, -1);
check('autre entrepôt 0 → -1 : alerte', count(queue()) === 2);

// 3. Retour au positif puis nouveau passage → nouvelle alerte
move($a, $wh, 5);
move($a, $wh, -4);
check('remonté à 3 puis -1 : nouvelle alerte', count(queue()) === 3);

// 4. Option désactivée : aucune alerte
$conf->global->MMIPRODUCT_STOCK_NEGATIVE_ALERT = 0;
$b = product('RM3999B'.$suffix);
move($b, $wh, -1);
check('option désactivée : pas d\'alerte', count(queue()) === 3);
$conf->global->MMIPRODUCT_STOCK_NEGATIVE_ALERT = 1;

// 5. Produit à lot
if (isModEnabled('productbatch')) {
	$c = product('RM3999C'.$suffix, 1);
	move($c, $wh, 1, 'LOTRM3999', dol_now() + 86400 * 30);
	move($c, $wh, -2, 'LOTRM3999');
	$q = queue();
	$last = end($q);
	check('produit à lot : alerte avec le lot', count($q) === 4 && $last['batch'] === 'LOTRM3999', json_encode($last));
}

// 6. Kit : le composant passe négatif via la sortie du kit
if (getDolGlobalString('PRODUIT_SOUSPRODUITS') && !getDolGlobalString('INDEPENDANT_SUBPRODUCT_STOCK')) {
	$kit = product('RM3999K'.$suffix);
	$comp = product('RM3999D'.$suffix);
	$pk = new Product($db);
	$pk->fetch($kit);
	$pk->add_sousproduit($kit, $comp, 2, 1);
	$before = count(queue());
	move($kit, $wh, -1);
	$fk = array_column(queue(), 'fk_product');
	check('kit : le composant passé négatif est alerté', in_array($comp, $fk), json_encode(queue()));
	check('kit : le kit lui-même aussi (0 → -1)', in_array($kit, $fk) && count(queue()) === $before + 2);
}

// 7. Regroupement : un seul email pour toute la requête
$items = queue();
list($subject, $body, $byproduct) = MMIProduct_StockNegative::build_message($db, $items);
check('un seul message regroupant tous les passages', substr_count($body, 'Entrepôt : ') === count($items), $body);
check('sujet : stock négatif', strpos($subject, 'Stock négatif') !== false, $subject);
check('corps : lien vers la fiche produit', strpos($body, '/product/card.php?id='.$a) !== false);
check('corps : utilisateur et origine', strpos($body, 'Utilisateur : '.$user->login) !== false && strpos($body, 'Origine : shipping #999999') !== false);

// 8. Mouvement annulé (absent de la base) : ignoré
$ghost = $items[0];
$ghost['mvt_id'] = 2147483000;
$kept = MMIProduct_StockNegative::committed($db, array_merge($items, array($ghost)));
check('mouvement annulé ignoré à l\'envoi', count($kept) === count($items));

// 9. Envoi (mails coupés) : événement agenda sur le produit, aucune exception
$n = MMIProduct_StockNegative::notify($db, $items);
check('notify : tous les passages notifiés', $n === count($items));
$o = $db->fetch_object($db->query('SELECT COUNT(*) as nb FROM '.MAIN_DB_PREFIX."actioncomm WHERE code='AC_MMI_STOCK_NEGATIVE' AND elementtype='product' AND fk_element=".$a));
check('événement agenda AC_MMI_STOCK_NEGATIVE sur le produit', $o && $o->nb == 1, json_encode($o));

// 10. Un échec dans le trigger ne bloque jamais le mouvement
$m = new MouvementStock($db);
$m->id = 0;
check('trigger sans mouvement : ignoré sans erreur', MMIProduct_StockNegative::check_movement($db, $m, $user) === false);

clear();
$db->rollback();

echo ($fail ? $fail.' échec(s)' : 'tout est OK')."\n";
exit($fail ? 1 : 0);
