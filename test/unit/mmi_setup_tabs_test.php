<?php
/* Unit test of the mmiproduct setup page tabs (RM4002). No database needed.
 * Needs mmicommon with tab support (RM4001).
 * php7.4 test/unit/mmi_setup_tabs_test.php
 */

$lib = dirname(__DIR__, 3).'/mmicommon/lib/mmi_parameters.lib.php';
require_once $lib;
if (!function_exists('mmi_parameters_tabs')) {
	echo "KO  mmicommon without setup tabs support (RM4001) in ".$lib."\n";
	exit(1);
}

$fails = 0;
function check($label, $condition)
{
	global $fails;
	echo ($condition ? 'OK  ' : 'KO  ').$label."\n";
	if (!$condition) {
		$fails++;
	}
}

$arrayofparameters = array();
$arrayofparametertabs = array();
require dirname(__DIR__, 2).'/core/parameters.inc.php';

$tabs = mmi_parameters_tabs($arrayofparametertabs, $arrayofparameters);
check('three tabs, in order: general, supplier, stock', array_keys($tabs) === array('general', 'supplier', 'stock'));

// Every enabled parameter is reachable in exactly one tab
$seen = array();
foreach (array_keys($tabs) as $tab) {
	foreach (mmi_parameters_filter_tab($arrayofparameters, $arrayofparametertabs, $tab) as $name => $def) {
		$seen[$name] = isset($seen[$name]) ? $seen[$name] + 1 : 1;
	}
}
$enabled = array_keys(array_filter($arrayofparameters, function ($d) {
	return !empty($d['enabled']);
}));
check('every enabled parameter is shown', array_diff($enabled, array_keys($seen)) === array());
check('no parameter is shown twice', max($seen) === 1);

// Every separator names an existing tab (no silent fallback)
foreach ($arrayofparameters as $name => $def) {
	if ($def['type'] === 'separator') {
		check('separator '.$name.' names a declared tab', isset($def['tab']) && isset($arrayofparametertabs[$def['tab']]));
	}
}

// Placement of the parameters that do not follow their section
$map = mmi_parameters_tab_map($arrayofparameters, $arrayofparametertabs);
check('fields and search in general', $map['MMIPRODUCT_FIELD_COMPOSED'] === 'general' && $map['MAIN_SEARCH_PRODUCT_BY_FOURN_LABEL'] === 'general');
check('order search focus in general', $map['MMIPRODUCT_ORDER_SEARCH_IDPROD_FOCUS'] === 'general');
check('supplier prices, coeff alert, competitor prices in supplier', $map['MMI_PRODUCT_PRODUCT_DEFAULT_SUPPLIER_UPDATE'] === 'supplier'
	&& $map['MMIPRODUCT_COEFF_EMAIL_ALERT_COEFF'] === 'supplier' && $map['MMIPRODUCT_PRICE_CONCURRENT_DAYS_MAX'] === 'supplier');
check('propal clone cost price and reduced supplier price in supplier', $map['MMI_PROPAL_CLONE_USE_NEW_COST_PRICE'] === 'supplier'
	&& $map['MMIPRODUCT_SUPPLIER_PRICE_REDUCTED_DISPLAY'] === 'supplier');
check('replenishment, stock alerts, composed stock, segments in stock', $map['MMI_PRODUCT_REPLENISH_AUTOCALC'] === 'stock'
	&& $map['MMIPRODUCT_ALERT_EMAIL_TO'] === 'stock' && $map['MMIPRODUCT_STOCK_COMPOSED_AUTO'] === 'stock'
	&& $map['MMIPRODUCT_STOCKMOVEMENTLIST_STOCK'] === 'stock' && $map['MMIPRODUCT_PRO_SERVICE_LEVEL'] === 'stock');

// Tab labels translated in fr_FR and en_US
foreach (array('fr_FR', 'en_US') as $lang) {
	$file = file_get_contents(dirname(__DIR__, 2).'/langs/'.$lang.'/mmiproduct.lang');
	foreach ($arrayofparametertabs as $tab => $def) {
		check($lang.' label for tab '.$tab, (bool) preg_match('/^'.preg_quote($def['label'], '/').'\s*=\s*\S/m', $file));
	}
}

// Module activation still declares the same constants ('tab' is ignored by init())
$const = mmi_parameters_to_const($arrayofparameters);
$expected = array_values(array_filter($enabled, function ($n) use ($arrayofparameters) {
	return $arrayofparameters[$n]['type'] !== 'separator';
}));
check('activation constants unchanged by the tabs', array_column($const, 0) === $expected);

exit($fails === 0 ? 0 : 1);
