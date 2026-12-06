<?php
/**
 * RM4044 — tâches planifiées natives Dolibarr (Outils > Tâches planifiées) du module.
 *
 * Remplace l'appel nocturne par curl de la route REST mmiproductapi/stock_empty_alert.
 * Contrat Dolibarr (cronjob::run_jobs) : constructeur ($db), retour 0 = succès, message dans $output.
 */
require_once DOL_DOCUMENT_ROOT.'/custom/mmiproduct/class/mmiproduct_stock.class.php';

class MMIProduct_Cron
{
	/** @var DoliDB */
	public $db;
	/** @var string */
	public $output = '';
	/** @var string */
	public $error = '';

	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Email des produits tombés en rupture dans les dernières 24 h (MMIPRODUCT_ALERT_EMAIL_TO).
	 *
	 * @return int 0 = succès, -1 = aucun destinataire configuré
	 */
	public function stockEmptyAlert()
	{
		$n = MMIProduct_Stock::_instance()->stock_empty_alert();
		if ($n < 0) {
			$this->error = $this->output = 'Alerte ruptures : aucun destinataire (MMIPRODUCT_ALERT_EMAIL_TO).';
			return -1;
		}
		$this->output = 'Alerte ruptures : '.($n ?$n.' produit(s) en rupture, email envoyé.' :'aucune rupture, pas d\'email.');
		return 0;
	}
}
