<?php
/**
 * Tests unitaires de MMI_Stock_Movement_History::computeRunningStock() — RM3617.
 * Sans dépendance (ni Dolibarr ni phpunit) : php7.4 test/unit/mmi_stock_movement_history_test.php
 * Code de sortie 0 si tout passe.
 */

require_once __DIR__.'/../../class/mmi_stock_movement_history.class.php';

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
function m($id, $date, $value, $batch = null)
{
	return ['id'=>$id, 'date'=>$date, 'value'=>$value, 'batch'=>$batch];
}
$H = 'MMI_Stock_Movement_History';

// Scénario du ticket (produit 3652) : un lot A en stock, réception d'un lot B → le stock produit s'additionne
$mvts = [
	m(10, '2023-11-06 08:00:30', 12, 'A'),
	m(11, '2023-11-08 06:27:59', -1, 'A'),
	m(12, '2023-12-19 09:31:44', 18, 'B'),
	m(13, '2023-12-22 07:24:11', -1, 'B'),
	m(14, '2024-01-02 08:49:01', -4, 'A'),
];
$r = $H::computeRunningStock($mvts);
check('entrée d\'un nouveau lot : s\'ajoute au stock produit (pas de remise à zéro)', $r[12]['stock'] == 29, json_encode($r[12]));
check('stock du lot reçu = quantité reçue', $r[12]['batch_stock'] == 18);
check('stock final produit = somme des mouvements', $r[14]['stock'] == 24);
check('stock du lot A suivi indépendamment', $r[14]['batch_stock'] == 7 && $r[13]['batch_stock'] == 17);

// Indépendance de l'ordre d'entrée (tri DESC de la liste, pagination)
$r2 = $H::computeRunningStock(array_reverse($mvts));
check('ordre inverse en entrée → même résultat', $r2 == $r);
$shuffled = $mvts;
shuffle($shuffled);
check('ordre aléatoire en entrée → même résultat', $H::computeRunningStock($shuffled) == $r);

// Même seconde : départage par id
$same = [m(67450, '2024-02-05 07:31:10', -7, 'B'), m(67449, '2024-02-05 07:31:10', -3, 'A'), m(1, '2024-02-01 00:00:00', 20, 'A')];
$r = $H::computeRunningStock($same);
check('même date : l\'id le plus petit passe en premier', $r[67449]['stock'] == 17 && $r[67450]['stock'] == 10);

// Validation / annulation d'expédition
$r = $H::computeRunningStock([m(1, '2023-11-01 00:00:00', 10), m(2, '2023-11-28 14:03:25', -4), m(3, '2023-11-28 14:03:39', 4), m(4, '2023-11-28 14:04:58', -4)]);
check('annulation puis revalidation', $r[2]['stock'] == 6 && $r[3]['stock'] == 10 && $r[4]['stock'] == 6);

// Produit sans lot : batch null et '' regroupés
$r = $H::computeRunningStock([m(1, '2024-01-01 00:00:00', 5, null), m(2, '2024-01-02 00:00:00', 3, '')]);
check('sans lot : batch_stock = stock', $r[2]['stock'] == 8 && $r[2]['batch_stock'] == 8);

// Décimales : pas de dérive flottante, pas de -0
$r = $H::computeRunningStock([m(1, '2024-01-01 00:00:00', 0.1), m(2, '2024-01-01 00:00:01', 0.2), m(3, '2024-01-01 00:00:02', -0.3)]);
check('0.1 + 0.2 - 0.3 = 0 exactement', $r[3]['stock'] === 0.0 && $H::format($r[3]['stock']) === '0');
check('format 0.3', $H::format($r[2]['stock']) === '0.3');
check('format entier', $H::format(100.0) === '100' && $H::format(-4.0) === '-4');
check('format décimal', $H::format(2.5) === '2.5');

// Liste vide
check('aucun mouvement → tableau vide', $H::computeRunningStock([]) === []);

echo "\n$n tests, $fail échec(s)\n";
exit($fail ? 1 : 0);
