<?php
/**
 * Copyright (C) 2026 MMI Mathieu Moulin <contact@iprospective.fr>
 *
 * Alerte email au passage d'un produit en stock négatif (RM3999).
 */

dol_include_once('custom/mmicommon/class/mmi_delayed.class.php');

/**
 * Collecte les passages en négatif pendant la requête (trigger STOCK_MOVEMENT, dans la transaction
 * du mouvement) et envoie l'alerte en fin de script, hors transaction : un seul email par requête.
 * Un mouvement annulé (rollback) n'existe plus en base au moment de l'envoi : il est ignoré.
 */
class MMIProduct_StockNegative extends MMI_Delayed_1_0
{
	// CLASS

	const MOD_NAME = 'mmiproduct';

	protected static $_instance;

	/**
	 * Passage de >= 0 à < 0 ? Le stock de l'entrepôt est déjà à jour quand STOCK_MOVEMENT est appelé.
	 *
	 * @param float $qty   Quantité signée du mouvement
	 * @param float $after Stock de l'entrepôt après le mouvement
	 * @return bool
	 */
	public static function crosses_zero($qty, $after)
	{
		$qty = (float) $qty;
		$after = (float) $after;
		return $qty < 0 && $after < 0 && ($after - $qty) >= 0;
	}

	/**
	 * Stock réel d'un produit dans un entrepôt (0 si la ligne n'existe pas ou a été supprimée).
	 */
	public static function warehouse_stock($db, $fk_product, $fk_entrepot)
	{
		$sql = 'SELECT reel FROM '.MAIN_DB_PREFIX.'product_stock'
			.' WHERE fk_product='.((int) $fk_product).' AND fk_entrepot='.((int) $fk_entrepot);
		$resql = $db->query($sql);
		if ($resql && ($obj = $db->fetch_object($resql)))
			return (float) $obj->reel;
		return 0.;
	}

	/**
	 * Appelé par le trigger STOCK_MOVEMENT. Ne lève jamais d'erreur : l'alerte ne doit pas bloquer le mouvement.
	 *
	 * @param DoliDB         $db
	 * @param MouvementStock $mvt
	 * @param User           $user
	 * @return bool alerte mise en file
	 */
	public static function check_movement($db, $mvt, $user)
	{
		if (!getDolGlobalInt('MMIPRODUCT_STOCK_NEGATIVE_ALERT'))
			return false;
		if (empty($mvt->id) || empty($mvt->product_id) || empty($mvt->entrepot_id))
			return false;

		$after = static::warehouse_stock($db, $mvt->product_id, $mvt->entrepot_id);
		if (!static::crosses_zero($mvt->qty, $after))
			return false;

		static::__init();
		static::_instance()->add(array(
			'mvt_id' => (int) $mvt->id,
			'fk_product' => (int) $mvt->product_id,
			'fk_entrepot' => (int) $mvt->entrepot_id,
			'qty' => (float) $mvt->qty,
			'before' => $after - (float) $mvt->qty,
			'after' => $after,
			'batch' => (string) $mvt->batch,
			'label' => (string) $mvt->label,
			'origin_type' => (string) $mvt->origin_type,
			'origin_id' => (int) $mvt->origin_id,
			'user_id' => (int) $user->id,
			'user_login' => (string) $user->login,
		));
		return true;
	}

	// OBJECT

	/** Passages en attente d'envoi (tests). */
	public function pending()
	{
		return $this->list;
	}

	/** Vide la file sans rien envoyer (tests). */
	public function clear()
	{
		$this->list = array();
	}

	/**
	 * Envoi groupé en fin de script.
	 */
	public function execute()
	{
		try {
			$this->notify($this->db, $this->list);
		} catch (Throwable $e) {
			dol_syslog(__METHOD__.' '.$e->getMessage(), LOG_ERR);
		}
		$this->list = array();
	}

	/**
	 * Ne garde que les mouvements encore en base (les autres ont été annulés).
	 */
	public static function committed($db, array $items)
	{
		if (empty($items))
			return array();
		$ids = array_map('intval', array_column($items, 'mvt_id'));
		$found = array();
		$resql = $db->query('SELECT rowid FROM '.MAIN_DB_PREFIX.'stock_mouvement WHERE rowid IN ('.implode(',', $ids).')');
		if ($resql) {
			while ($obj = $db->fetch_object($resql))
				$found[(int) $obj->rowid] = true;
		}
		return array_values(array_filter($items, function ($it) use ($found) {
			return isset($found[$it['mvt_id']]);
		}));
	}

	/**
	 * Construit le sujet et le corps de l'email.
	 *
	 * @param DoliDB $db
	 * @param array  $items Passages en négatif (déjà filtrés)
	 * @return array array(sujet, corps, lignes par produit pour les événements)
	 */
	public static function build_message($db, array $items)
	{
		require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
		require_once DOL_DOCUMENT_ROOT.'/product/stock/class/entrepot.class.php';

		$products = array();
		$warehouses = array();
		$blocks = array();
		$byproduct = array();
		foreach ($items as $it) {
			if (!isset($products[$it['fk_product']])) {
				$p = new Product($db);
				$p->fetch($it['fk_product']);
				$products[$it['fk_product']] = $p;
			}
			if (!isset($warehouses[$it['fk_entrepot']])) {
				$w = new Entrepot($db);
				$warehouses[$it['fk_entrepot']] = $w->fetch($it['fk_entrepot']) > 0 ? $w->ref : '#'.$it['fk_entrepot'];
			}
			$p = $products[$it['fk_product']];
			$origin = $it['origin_type'] !== '' ? $it['origin_type'].($it['origin_id'] > 0 ? ' #'.$it['origin_id'] : '') : '-';
			$text = 'Produit : '.$p->ref.' - '.$p->label."\n"
				.'Entrepôt : '.$warehouses[$it['fk_entrepot']]."\n"
				.'Stock entrepôt : '.static::num($it['before']).' → '.static::num($it['after']).' (mouvement '.static::num($it['qty']).')'."\n"
				.'Stock total du produit : '.static::num(static::product_total($db, $it['fk_product']))."\n"
				.($it['batch'] !== '' ? 'Lot : '.$it['batch']."\n" : '')
				.'Mouvement : #'.$it['mvt_id'].($it['label'] !== '' ? ' '.$it['label'] : '')."\n"
				.'Origine : '.$origin."\n"
				.'Utilisateur : '.$it['user_login']."\n"
				.DOL_MAIN_URL_ROOT.'/product/card.php?id='.$it['fk_product'];
			$blocks[] = $text;
			$byproduct[$it['fk_product']][] = $text;
		}

		$refs = array_unique(array_map(function ($p) {
			return $p->ref;
		}, $products));
		$subject = '[Dolibarr] Stock négatif : '.(count($refs) <= 3 ? implode(', ', $refs) : count($refs).' produits');
		$body = (count($items) > 1 ? count($items).' passages en stock négatif' : 'Un produit est passé en stock négatif')
			.' :'."\n\n".implode("\n\n", $blocks)."\n";

		return array($subject, $body, $byproduct);
	}

	public static function product_total($db, $fk_product)
	{
		$resql = $db->query('SELECT SUM(reel) as total FROM '.MAIN_DB_PREFIX.'product_stock WHERE fk_product='.((int) $fk_product));
		$obj = $resql ? $db->fetch_object($resql) : null;
		return $obj ? (float) $obj->total : 0.;
	}

	protected static function num($v)
	{
		return rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.');
	}

	/**
	 * Événement agenda sur chaque produit + un email.
	 *
	 * @return int nombre de passages notifiés
	 */
	public static function notify($db, array $items)
	{
		$items = static::committed($db, $items);
		if (empty($items))
			return 0;

		require_once DOL_DOCUMENT_ROOT.'/comm/action/class/actioncomm.class.php';
		require_once DOL_DOCUMENT_ROOT.'/core/class/CMailFile.class.php';
		require_once DOL_DOCUMENT_ROOT.'/user/class/user.class.php';

		list($subject, $body, $byproduct) = static::build_message($db, $items);

		$owner = new User($db);
		$owner->fetch($items[0]['user_id'] > 0 ? $items[0]['user_id'] : 0);
		foreach ($byproduct as $fk_product => $texts) {
			$ac = new ActionComm($db);
			$ac->type_code = 'AC_OTH_AUTO';
			$ac->code = 'AC_MMI_STOCK_NEGATIVE';
			$ac->label = 'Passage en stock négatif';
			$ac->note_private = implode("\n\n", $texts);
			$ac->datep = dol_now();
			$ac->percentage = -1;
			$ac->userownerid = $owner->id > 0 ? $owner->id : $items[0]['user_id'];
			$ac->elementtype = 'product';
			$ac->fk_element = $fk_product;
			if ($ac->create($owner) < 0)
				dol_syslog(__METHOD__.' actioncomm '.$ac->error, LOG_WARNING);
		}

		$to = getDolGlobalString('MMIPRODUCT_STOCK_NEGATIVE_ALERT_EMAIL_TO', getDolGlobalString('MMIPRODUCT_ALERT_EMAIL_TO'));
		if (empty($to)) {
			dol_syslog(__METHOD__.' no recipient (MMIPRODUCT_STOCK_NEGATIVE_ALERT_EMAIL_TO / MMIPRODUCT_ALERT_EMAIL_TO)', LOG_WARNING);
			return count($items);
		}
		$from = getDolGlobalString('MMIPRODUCT_ALERT_EMAIL_FROM', getDolGlobalString('MAIN_MAIL_EMAIL_FROM'));
		$mail = new CMailFile($subject, $to, $from, $body);
		if (!$mail->sendfile())
			dol_syslog(__METHOD__.' email error '.$mail->error, LOG_ERR);

		return count($items);
	}
}
