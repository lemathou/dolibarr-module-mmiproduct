# Changelog — MMIProduct (« MMI Gestion produit avancée »)

Module Dolibarr d'iProspective. Historique reconstruit depuis git (non tagué — regroupé par thème ; branche d'intégration `19.0`).

## Non publié — branche `4044-cron-calicote-passer-en-taches-planifiees-dolibarr` (2026-12)
- Alerte quotidienne des ruptures en tâche planifiée native Dolibarr (`MMIProductStockEmptyAlert`, classe `MMIProduct_Cron`, désactivée par défaut) (RM4044) ; `stock_empty_alert()` renvoie le nombre de produits (-1 sans destinataire) ; la route REST `stock_empty_alert` exige une clé d'API et retrouve sa bonne URL (elle était déclarée `lot_ddm_old_remove/`). Test : `test/functional/cron_stock_empty_alert_test.php`.

## Non publié — branche `3999-mmiproduct-alerte-email-au-passage-d-un-produit-en` (2026-12)
- Alerte email au passage d'un produit en stock négatif dans un entrepôt (RM3999) : option `MMIPRODUCT_STOCK_NEGATIVE_ALERT` (désactivée par défaut) et destinataire `MMIPRODUCT_STOCK_NEGATIVE_ALERT_EMAIL_TO` (repli sur `MMIPRODUCT_ALERT_EMAIL_TO`), onglet Stock & réappro. Alerte seulement au passage de ≥ 0 à < 0, un email par requête, événement agenda `AC_MMI_STOCK_NEGATIVE` sur le produit ; envoi en fin de script, hors transaction, mouvements annulés ignorés ; ne bloque jamais le mouvement. Test : `test/functional/stock_negative_alert_test.php`.

## Non publié — branche `4002-onglets-setup` (2026-11)
- Page de configuration en 3 onglets : Général, Fournisseurs & prix, Stock & réappro (RM4002, moteur d'onglets de mmicommon RM4001). Aucun paramètre ajouté ni retiré ; les constantes créées à l'activation sont inchangées. Avec un mmicommon antérieur, la page reste affichée à plat.

## Non publié — branche `1653-dolibarr-19-to-22-clean-migration` (2026-06)
- Documentation : `README.md` et `CHANGELOG.md` réels (remplacement du boilerplate ModuleBuilder), à jour de la v1.1.2 (réappro EOQ, empilement de coûts, produits PRO).
- Libellés extrafields de coût différenciés en fr_FR (les 3 « Frais d'acheminement » identiques distingués) + ajoutés en en_US ; libellé `packaging_cost_price` ajouté.
- Correction de coquilles de libellés.
- Nettoyage des traces ModuleBuilder résiduelles (`modulebuilder.txt`, `.tx/config`, `build/makepack-*.conf`, `mmiproductindex.php`, clés `MyPageName`/`MyWidget`).
- En cours : normalisation et préparation compatibilité Dolibarr v19 → v22.

## Réapprovisionnement — EOQ & niveau de service (2024-2026)
- Réappro étape 2 : recalcul auto hebdo + override manuel (RM324). Stabilisation page fournisseur + `stats_refresh` (RM1444). Fiabilisation `replenish.php` : bugs, code mort, stock projeté (RM1870).
- Niveau de service différencié par segment + câblage StockCheck (RM1854). Recalcul stats+seuils en AJAX par paquets (RM1864).
- Page de stats réappro, extrafields réappro (`replenish_service_level`, `replenish_analysis_days`, `replenish_safety_stock`, `replenish_batch_ddm_delay`), liste fournisseurs (vues alternatives), exclusion des fournisseurs sans produits Presta actifs, qté de commande, options d'affichage.

## Prix fournisseur sur documents & packaging
- Prix unitaire fournisseur sur les lignes de document (`19.0-document-fournisseur-price`). Arrondis/décimales du calcul HT & TTC concurrent. Option `MMIPRODUCT_PRICE_CONCURRENT_DAYS_MAX`.
- Valeur de packaging par défaut sur le produit ; fix d'attribution de packaging par défaut.
- Hook `formAddProductToDocumentCard` : stock avec DDM/DLC à l'ajout d'un produit sur commande fournisseur.

## Prix & marge
- Méthode de calcul du prix de vente (prix min, coeff), taux de marque par catégorie, coeff marge fournisseur. Affichage complet de la marge dans l'aide prix produit.
- Option `cost_price` au clonage de propale. Avertissement marge trop basse à la validation d'un document. Calcul prix de vente automatique avec option décimales. Fix triggers, protection d'exécution des fichiers.

## Veille concurrentielle
- URLs concurrents et historique des prix, import et gestion concurrents, fixes remise / suppression prix concurrent.

## Produits clients PRO
- Suivi produits clients PRO (catégorie `MMIPRODUCT_PRO_PRODUCT_CATEGORY`), option « tous produits » (pas seulement PRO), tri.

## Stock & inventaire
- Script d'ajout d'un mouvement de stock manquant (stock = somme des mouvements). Stock à une date (produits à historique réel). MAJ inventaire depuis CSV. Fix quantité réservée, fix stock entrepôt.

## Catégories / saisons / divers
- Univers (sur-catégorie) associé à la catégorie produit + focus recherche idprod. Dates de saison. Champ `garantie` depuis MMIPrestasync. Affichage dynamique du prix remisé, option ligne produit par fournisseur. Helper `mmi_prices::price_format` (MMICommon).

## Initial — 2023-03
- Numéro de module MMI, fichiers manquants, initialisation.
