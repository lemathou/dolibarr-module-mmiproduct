<?php

// Onglets de la page de configuration (RM4002, moteur mmicommon RM4001).
// Chaque séparateur porte son onglet ; les paramètres qui suivent en héritent.
// Un ancien mmicommon ignore les clés 'tab' et affiche la liste à plat.
$arrayofparametertabs = array(
	'general' => array('label' => 'MMIProductTabGeneral'),
	'supplier' => array('label' => 'MMIProductTabSupplier'),
	'stock' => array('label' => 'MMIProductTabStock'),
);

// Parameters
$arrayofparameters = array(
	'MMI_PRODUCT_SUPPLIER_LIST_BARCODE'=>array('type'=>'yesno', 'enabled'=>1, 'default'=>1),
	// Champs supplémentaires
	'MMIPRODUCT_FIELDS'=>array('type'=>'separator', 'enabled'=>1, 'tab'=>'general'),
	'MMIPRODUCT_FIELD_COMPOSED'=>array('type'=>'yesno', 'enabled'=>1, 'default'=>0),
	'MMIPRODUCT_FIELD_PUBLIC_PRICE'=>array('type'=>'yesno', 'enabled'=>1, 'default'=>0),
	'MMIPRODUCT_FIELD_CUSTOM'=>array('type'=>'yesno', 'enabled'=>1, 'default'=>0),
	'MMIPRODUCT_FIELD_SUPPLIER_DIRECT_DELIVERY'=>array('type'=>'yesno','enabled'=>1, 'default'=>0),
	'MAIN_SHOW_ADDED_PRODUCT_LABEL'=>array('type'=>'yesno','enabled'=>1, 'default'=>0),
	'MMIPRODUCT_TOOLTIP_SHOW_SUPPLIER_REF'=>array('type'=>'yesno','enabled'=>1, 'default'=>0),

	// Supplier price
	'MMI_PRODUCT_SUPPLIER_UPDATE'=>array('type'=>'separator', 'enabled'=>1, 'tab'=>'supplier'),
	'MMI_PRODUCT_PRODUCT_DEFAULT_SUPPLIER_UPDATE'=>array('type'=>'yesno', 'enabled'=>1, 'default'=>1),
	// Destinataire des alertes de remplacement du fournisseur par défaut (défaut : MMIPRODUCT_ALERT_EMAIL_TO) — RM3233
	'MMIPRODUCT_DEFAULT_SUPPLIER_ALERT_EMAIL_TO'=>array('type'=>'string', 'enabled'=>1, 'default'=>''),

	// Recherche
	'MAIN_SEARCH_PRODUCT'=>array('type'=>'separator', 'enabled'=>1, 'tab'=>'general'),
	'MAIN_SEARCH_PRODUCT_BY_FOURN_LABEL'=>array('type'=>'yesno','enabled'=>1, 'default'=>0),
	'MAIN_SEARCH_PRODUCT_BY_FOURN_SHOW_MULTIPLE'=>array('type'=>'yesno','enabled'=>1, 'default'=>0),
	'MMIPRODUCT_PRICEMARGIN'=>array('type'=>'yesno','enabled'=>1, 'default'=>0),

	// Alertes Stock & Commandes fournisseur
	'MMIPRODUCT_REPLENISH'=>array('type'=>'separator', 'enabled'=>1, 'tab'=>'stock'),
	'MMIPRODUCT_FIELD_SEASON_DATE'=>array('type'=>'yesno','enabled'=>1, 'default'=>0),
	'MMI_PRODUCT_REPLENISH_INFO_SEUIL'=>array('type'=>'int','enabled'=>1, 'default'=>0),
	'MMI_PRODUCT_REPLENISH_WARN_SEUIL'=>array('type'=>'int','enabled'=>1, 'default'=>0),
	'MMI_PRODUCT_REPLENISH_ALERT_SEUIL'=>array('type'=>'int','enabled'=>1, 'default'=>0),
	'MMI_PRODUCT_REPLENISH_AUTOCALC'=>array('type'=>'int','enabled'=>1, 'default'=>0),
	// Calcul des seuils (RM3491) : plancher (jours) du dénominateur de la demande journalière (défaut 30) ;
	// remise à zéro des seuils des produits sans vente sur la fenêtre (défaut oui, sautée si stats périmées)
	'MMIPRODUCT_REPLENISH_MIN_STOCK_DAYS'=>array('type'=>'int','enabled'=>1, 'default'=>30),
	'MMIPRODUCT_REPLENISH_RESET_NO_SALES'=>array('type'=>'yesno','enabled'=>1, 'default'=>1),
	// Colonnes optionnelles de la page de réappro du coeur (/product/stock/replenish.php) — RM2865
	'MMIPRODUCT_REPLENISH_HIDE_DESIREDSTOCK'=>array('type'=>'yesno','enabled'=>1, 'default'=>0),
	'MMIPRODUCT_REPLENISH_HIDE_STOCKLIMIT'=>array('type'=>'yesno','enabled'=>1, 'default'=>0),
	'MMIPRODUCT_REPLENISH_SHOW_EAN'=>array('type'=>'yesno','enabled'=>1, 'default'=>0),

	'MMI_PROPAL_CLONE_USE_NEW_COST_PRICE'=>array('type'=>'yesno','enabled'=>1, 'default'=>0, 'tab'=>'supplier'),
	'MMIPRODUCT_STOCK_COMPOSED_AUTO'=>array('type'=>'yesno','enabled'=>1, 'default'=>0),
	'MMIPRODUCT_STOCK_COMPOSED_USE_RESERVED'=>array('type'=>'yesno','enabled'=>1, 'default'=>0),
	
	'MMIPRODUCT_ALERT_EMAIL_FROM'=>array('type'=>'string','enabled'=>1, 'default'=>''),
	'MMIPRODUCT_ALERT_EMAIL_TO'=>array('type'=>'string','enabled'=>1, 'default'=>''),

	'MMIPRODUCT_ORDER_SEARCH_IDPROD_FOCUS'=>array('type'=>'yesno','enabled'=>1, 'default'=>0, 'tab'=>'general'),
	//'MMIPRODUCT_MARGIN_DATE_AUTOCHANGE'=>array('type'=>'yesno','enabled'=>1, 'default'=>0),
	// Prix fournisseur
	'MMIPRODUCT_SUPPLIER_PRICE_REDUCTED_DISPLAY'=>array('type'=>'yesno','enabled'=>1, 'default'=>0, 'tab'=>'supplier'),

	// Alerte coeff
	'MMIPRODUCT_COEFF_EMAIL_ALERT'=>array('type'=>'separator', 'enabled'=>1, 'tab'=>'supplier'),
	'MMIPRODUCT_COEFF_EMAIL_ALERT_COEFF'=>array('type'=>'decimal','enabled'=>1, 'default'=>0),
	'MMIPRODUCT_COEFF_EMAIL_ALERT_FROM'=>array('type'=>'string','enabled'=>1, 'default'=>''),
	'MMIPRODUCT_COEFF_EMAIL_ALERT_TO'=>array('type'=>'string','enabled'=>1, 'default'=>''),

	'MMIPRODUCT_STOCK'=>array('type'=>'separator', 'enabled'=>1, 'tab'=>'stock'),
	'MMIPRODUCT_STOCKMOVEMENTLIST_STOCK'=>array('type'=>'yesno','enabled'=>1, 'default'=>0),
	// Alerte email au passage d'un produit/entrepôt en stock négatif — RM3999
	'MMIPRODUCT_STOCK_NEGATIVE_ALERT'=>array('type'=>'yesno','enabled'=>1, 'default'=>0),
	'MMIPRODUCT_STOCK_NEGATIVE_ALERT_EMAIL_TO'=>array('type'=>'string','enabled'=>1, 'default'=>''),

	'MMIPRODUCT_PRICE_CONCURRENT'=>array('type'=>'separator', 'enabled'=>1, 'tab'=>'supplier'),
	'MMIPRODUCT_PRICE_CONCURRENT_DAYS_MAX'=>array('type'=>'int','enabled'=>1, 'default'=>0),

	// Segments produit (réappro : niveau de service par segment)
	'MMIPRODUCT_PRO'=>array('type'=>'separator', 'enabled'=>1, 'tab'=>'stock'),
	'MMIPRODUCT_PRO_PRODUCT_CATEGORY'=>array('type'=>'int', 'enabled'=>1, 'default'=>0),
	//'MMIPRODUCT_PRO_CUSTOMER_CATEGORY'=>array('type'=>'int', 'enabled'=>1), // Use extrafield pro in soc
	'MMIPRODUCT_STOCKCHECK_PRODUCT_CATEGORY'=>array('type'=>'int', 'enabled'=>1, 'default'=>0),
	// Niveau de service (coeff Z) appliqué aux produits du segment pour le calcul du stock de sécurité réappro.
	// Valeurs usuelles : 1.28=90%, 1.65=95%, 1.96=97.5%, 2.33=99%. Le produit prend le Z le plus élevé applicable.
	'MMIPRODUCT_PRO_SERVICE_LEVEL'=>array('type'=>'string', 'enabled'=>1, 'default'=>''),
	'MMIPRODUCT_STOCKCHECK_SERVICE_LEVEL'=>array('type'=>'string', 'enabled'=>1, 'default'=>''),
);
