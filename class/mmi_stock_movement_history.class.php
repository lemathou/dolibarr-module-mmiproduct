<?php
/**
 * Stock historique d'un produit dans un entrepôt après chaque mouvement — RM3617.
 *
 * Utilisé par la colonne « Stock réel après mvt » de la liste des mouvements de stock
 * (hook printFieldListValue, contexte stockmovementlist). Le calcul porte sur TOUT
 * l'historique du couple produit × entrepôt, en ordre chronologique (date puis id) :
 * la valeur affichée ne dépend donc ni du tri de la liste, ni de la pagination, ni des
 * filtres. Le stock du lot est calculé en parallèle pour les produits à lots.
 */
class MMI_Stock_Movement_History
{
	/**
	 * @var array<string, array<int, array{stock: float, batch_stock: float}>> cache par couple "produit-entrepôt"
	 */
	protected static $cache = [];

	/**
	 * Calcul pur (sans base) du stock après chaque mouvement.
	 *
	 * @param array $movements liste de ['id' => int, 'date' => 'Y-m-d H:i:s', 'value' => float, 'batch' => ?string], dans n'importe quel ordre
	 * @return array<int, array{stock: float, batch_stock: float}> indexé par id de mouvement
	 */
	public static function computeRunningStock(array $movements)
	{
		usort($movements, function ($a, $b) {
			$cmp = strcmp((string) $a['date'], (string) $b['date']);
			return $cmp !== 0 ? $cmp : ((int) $a['id'] <=> (int) $b['id']);
		});

		$stock = 0.0;
		$batches = [];
		$result = [];
		foreach ($movements as $m) {
			$value = (float) $m['value'];
			$batch = (string) ($m['batch'] ?? '');
			$stock = self::clean($stock + $value);
			$batches[$batch] = self::clean(($batches[$batch] ?? 0.0) + $value);
			$result[(int) $m['id']] = ['stock' => $stock, 'batch_stock' => $batches[$batch]];
		}

		return $result;
	}

	/**
	 * Stock après chaque mouvement du couple produit × entrepôt (requête mise en cache pour la durée du script).
	 *
	 * @param DoliDB $db
	 * @param int $fk_product
	 * @param int $fk_entrepot
	 * @return array<int, array{stock: float, batch_stock: float}>|null null en cas d'erreur SQL
	 */
	public static function forProductWarehouse($db, $fk_product, $fk_entrepot)
	{
		$key = ((int) $fk_product).'-'.((int) $fk_entrepot);
		if (array_key_exists($key, self::$cache)) {
			return self::$cache[$key];
		}

		$sql = 'SELECT rowid, datem, value, batch'
			.' FROM '.MAIN_DB_PREFIX.'stock_mouvement'
			.' WHERE fk_product = '.((int) $fk_product)
			.' AND fk_entrepot = '.((int) $fk_entrepot);
		$resql = $db->query($sql);
		if (!$resql) {
			dol_syslog(__METHOD__.' '.$db->lasterror(), LOG_ERR);
			return self::$cache[$key] = null;
		}

		$movements = [];
		while ($obj = $db->fetch_object($resql)) {
			$movements[] = ['id' => $obj->rowid, 'date' => $obj->datem, 'value' => $obj->value, 'batch' => $obj->batch];
		}
		$db->free($resql);

		return self::$cache[$key] = self::computeRunningStock($movements);
	}

	/**
	 * Vide le cache (tests).
	 */
	public static function resetCache()
	{
		self::$cache = [];
	}

	/**
	 * Arrondi d'affichage : évite la dérive des flottants et le « -0 ».
	 *
	 * @param float $value
	 * @return float
	 */
	public static function clean($value)
	{
		$value = round((float) $value, 6);
		return $value == 0 ? 0.0 : $value;
	}

	/**
	 * Formatage d'une quantité pour la liste (pas de décimales inutiles).
	 *
	 * @param float $value
	 * @return string
	 */
	public static function format($value)
	{
		return rtrim(rtrim(number_format((float) $value, 6, '.', ''), '0'), '.');
	}
}
