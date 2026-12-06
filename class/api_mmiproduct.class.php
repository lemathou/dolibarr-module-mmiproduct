<?php

use Luracast\Restler\RestException;

dol_include_once('custom/mmicommon/class/mmi_prestasyncapi.class.php');
dol_include_once('custom/mmiproduct/class/mmiproduct_stock.class.php');

class MMIProductApi extends MMI_PrestasyncApi_1_0
{
	/**
	 * Recalculate Kit Stock
	 *
	 * @param int   $id             Id of product kit
	 * @param array $request_data   Datas
	 * @return int
	 *
	 * @url kit_stock_calculate/{id}
	 */
	function kit_stock_calculate($id, $request_data=[])
	{
		//trigger_error('kit_stock_calculate:'.$id);
		// Delayed stock calculate
		static::_getsynchrouser();
		MMIProduct_Stock::_instance()->stock_calculate($id);
		return 1;
	}

	/**
	 * Daily out of stock alert
	 *
	 * RM4044 : plus appelée par le cron (tâche planifiée Dolibarr MMIProductStockEmptyAlert).
	 * Protégée : clé d'API exigée. L'URL était déclarée à tort « lot_ddm_old_remove/ ».
	 *
	 * @param array $request_data   Datas
	 * @return int
	 *
	 * @url stock_empty_alert/
	 * @access protected
	 */
	function stock_empty_alert($request_data=[])
	{
		//trigger_error('kit_stock_calculate:'.$id);
		// Delayed stock calculate
		static::_getsynchrouser();
		$ret = MMIProduct_Stock::_instance()->stock_empty_alert();
		//return $ret;
		//var_dump('hhh');
		return 1;
	}
}

MMIProductApi::__init();
