<?php
/**
 * RM4044 — l'alerte de ruptures tourne comme tâche planifiée native Dolibarr.
 * Tâche créée telle que déclarée par le descripteur, lancée par le moteur (Cronjob::run_jobs).
 * Transaction ANNULÉE. Aucun email : seul le cas « pas de destinataire » est exécuté.
 * Lancer : php7.4 htdocs/custom/mmiproduct/test/functional/cron_stock_empty_alert_test.php — NE PAS lancer en prod.
 */
$racine_test = realpath(__DIR__.'/../../../..');
if (php_sapi_name() !== "cli") { exit(1); }
define("NOREQUIREMENU", 1); define("NOREQUIREHTML", 1); define("NOCSRFCHECK", 1);
$racine = realpath(__DIR__."/../../../.."); $_SERVER["DOCUMENT_ROOT"] = $racine; chdir($racine);
require_once $racine."/master.inc.php";
global $db, $conf, $user;
$fails = 0;
function check($label, $cond, $detail = "") { global $fails; echo ($cond ? "ok   " : "FAIL ").$label.(!$cond && $detail !== "" ? " — ".$detail : "")."\n"; if (!$cond) $fails++; }
if (empty($user) || empty($user->id)) { $user = new User($db); $o = $db->fetch_object($db->query("SELECT rowid FROM ".MAIN_DB_PREFIX."user WHERE admin=1 AND statut=1 ORDER BY rowid LIMIT 1")); $user->fetch($o->rowid); $user->getrights(); }
$conf->global->MAIN_DISABLE_ALL_MAILS = 1; $conf->global->MMIPRESTASYNC_SYNC = 0;
/** Crée la tâche planifiée telle que déclarée par le descripteur, puis la lance par le moteur Dolibarr. */
function run_declared_job($modclass, $modfile, $label, $params = null)
{
	global $db, $user;
	require_once DOL_DOCUMENT_ROOT.'/cron/class/cronjob.class.php';
	require_once $modfile;
	$mod = new $modclass($db);
	$decl = null;
	foreach ($mod->cronjobs as $c) if ($c['label'] === $label) $decl = $c;
	if (!$decl) return array('error' => 'tâche '.$label.' non déclarée dans '.$modclass);
	$job = new Cronjob($db);
	$job->label = $decl['label'].' (test '.mt_rand().')'; $job->jobtype = $decl['jobtype'];
	$job->classesname = $decl['class']; $job->objectname = $decl['objectname'];
	$job->methodename = $decl['method']; $job->params = $params === null ? $decl['parameters'] : $params;
	$job->frequency = $decl['frequency']; $job->unitfrequency = $decl['unitfrequency'];
	$job->datestart = dol_now(); $job->status = 1; $job->module_name = strtolower(preg_replace('/^mod/', '', $modclass));
	$job->entity = 1; $job->priority = 50; $job->test = '1';
	$job->datenextrun = dol_now();
	if ($job->create($user) <= 0) return array('error' => 'create: '.$job->error.' '.implode(', ', $job->errors));
	$job->run_jobs($user->login);
	return array('result' => (int) $job->lastresult, 'output' => (string) $job->lastoutput, 'decl' => $decl);
}
$db->begin();
$conf->global->MMIPRODUCT_ALERT_EMAIL_TO = '';
$r = run_declared_job('modMMIProduct', DOL_DOCUMENT_ROOT.'/custom/mmiproduct/core/modules/modMMIProduct.class.php', 'MMIProductStockEmptyAlert');
check('déclarée dans le descripteur', empty($r['error']), isset($r['error']) ? $r['error'] : '');
check('désactivée par défaut, quotidienne', isset($r['decl']) && $r['decl']['status'] === 0 && $r['decl']['frequency'] * $r['decl']['unitfrequency'] === 86400);
check('sans destinataire : la tâche passe en erreur (visible)', isset($r['result']) && $r['result'] !== 0, json_encode($r));
check('sans destinataire : message explicite', isset($r['output']) && strpos($r['output'], 'aucun destinataire') !== false, isset($r['output']) ? $r['output'] : '');
$db->rollback();
echo ($fails ? $fails.' échec(s)' : 'tout est OK')."\n";
exit($fails ? 1 : 0);
