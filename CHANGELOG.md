# Changelog — MMIProduct

Toutes les évolutions notables, avec dates (ISO).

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
## [1.1.2] — 2026-10-28

### Modifié
- Migration Dolibarr 20.0 (RM3565).
- Documentation : README complet (fonctionnalités, prérequis, configuration) et CHANGELOG daté (RM3569).

## Historique daté

- 2026-10-28 — Merge branch '3567-cleanup-mmiproduct' into '20.0'
- 2026-10-28 — RM3567 mmiproduct : retrait du debug (actif et commente) et du case trigger mort
- 2026-10-28 — Merge 19.0 into 20.0 (var_dump, clean-migration, RM3233 default supplier)
- 2026-10-28 — Merge 1653 clean-migration into 19.0 (docs + retrait var_dump)
- 2026-06-08 — MMIProduct : retrait des var_dump de debug dans le calcul prix/marge (#1653)
- 2026-06-08 — MMIProduct : retrait des var_dump de debug dans le calcul prix/marge (#1653)
- 2026-10-20 — Merge branch '3491-sandrine-me-remonte-des-anomalies-dans-l' into '19.0'
- 2026-10-20 — RM3491 réappro : calcul des seuils fiabilisé, remise à zéro des produits sans vente, audit rejouable
- 2026-10-07 — Merge branch '3411-menu-leftmenu-propre' into '19.0'
- 2026-10-06 — RM3411 — Menus : leftmenu propre, jamais celui du parent
- 2026-09-21 — Merge branch '3289-bascule-fournisseur-les-produits-sans-pr' into '19.0'
- 2026-09-21 — RM3289 bascule : notifier la synchro pour les produits sans prix d'achat
- 2026-09-21 — Merge branch '3224-migrer-fusionner-des-fournisseurs-dans-p' into '19.0'
- 2026-09-21 — RM3224 script de bascule fournisseur en ligne de commande
- 2026-09-21 — Merge branch '3235-mmiproduct-bascule-des-produits-d-un-fou' into '19.0'
- 2026-09-21 — RM3235 tests : cas réel NT FOOD (historique préservé) et langue forcée
- 2026-09-21 — RM3235 bascule des produits d'un fournisseur vers un autre
- 2026-09-21 — Merge branch '3233-mmiproduct-trigger-fournisseur-par-defau' into '19.0'
- 2026-09-18 — RM3233 fournisseur par défaut : ne change que si le défaut n'a plus de prix
- 2026-08-31 — Merge branch '2869-reappro-ligne-de-filtres-decalee' into '19.0'
- 2026-08-31 — Merge branch '2865-page-reappro-masquer-les-colonnes-stock' into '19.0'
- 2026-08-28 — RM2869 réappro : cellule de filtre pour la colonne « Emballage »
- 2026-08-27 — RM2865 réappro : 3 constantes de colonnes optionnelles
- 2026-08-06 — Migration v20 : adapter les acces schema renommes en 20.0
- 2026-07-28 — Merge branch '1566-consenza-fournisseur-apparait-page' into '19.0'
