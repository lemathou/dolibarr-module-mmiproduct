<?php
/**
 * Copyright (C) 2026 MMI Mathieu Moulin <contact@iprospective.fr>
 */

require_once DOL_DOCUMENT_ROOT.'/core/triggers/dolibarrtriggers.class.php';

/**
 * Alerte au passage d'un produit en stock négatif (RM3999).
 */
class InterfaceProduct_Stock_Negative extends DolibarrTriggers
{
	public function __construct($db)
	{
		$this->db = $db;

		$this->name = preg_replace('/^Interface/i', '', get_class($this));
		$this->family = "demo";
		$this->description = "MMI Product negative stock alert";
		$this->version = 'development';
		$this->picto = 'logo@mmiproduct';
	}

	public function getName()
	{
		return $this->name;
	}

	public function getDesc()
	{
		return $this->description;
	}

	/**
	 * Toujours 0 : une erreur ici annulerait le mouvement de stock.
	 *
	 * @param string 		$action 	Event action code
	 * @param CommonObject 	$object 	Object
	 * @param User 			$user 		Object user
	 * @param Translate 	$langs 		Object langs
	 * @param Conf 			$conf 		Object conf
	 * @return int
	 */
	public function runTrigger($action, $object, User $user, Translate $langs, Conf $conf)
	{
		if ($action !== 'STOCK_MOVEMENT' || !isModEnabled('mmiproduct') || !getDolGlobalInt('MMIPRODUCT_STOCK_NEGATIVE_ALERT'))
			return 0;

		try {
			require_once DOL_DOCUMENT_ROOT.'/custom/mmiproduct/class/mmiproduct_stock_negative.class.php';
			MMIProduct_StockNegative::check_movement($this->db, $object, $user);
		} catch (Throwable $e) {
			dol_syslog(__METHOD__.' '.$e->getMessage(), LOG_ERR);
		}

		return 0;
	}
}
