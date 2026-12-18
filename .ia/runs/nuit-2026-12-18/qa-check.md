RAPPORT QA — nuit/2026-12-18 (main..HEAD, 5 commits)
Go : oui
Base du verdict : rejoué moi-même : `ddev exec "vendor/bin/phpunit"` = OK, 1295 tests, 10451 assertions, 2 min 02 ; `php -l` sur tous les .php modifiés = aucune erreur ; clés des `lang/fr` comparées entre main et HEAD (aucune clé renommée : seules retirées `wishlists.delete_confirm`, `mine.given_about`, `pack.reference`, remplacées ou devenues sans objet ; ajoutées `wishlists.delete_title/delete_text`, `kitchens`, `space.view`) ; grep des clés retirées dans le code non-test = aucune référence (le `review.delete_confirm` encore utilisé est intact) ; aucun skip/incomplete ajouté, aucun test supprimé dans le diff ; les changements de lang de/en sont limités aux clés fonctionnelles (pas de remplacement offre/annonce hors fr).
Ne couvre pas : rendu dans l'app mobile (rien rejoué sur émulateur) ; relecture exhaustive de chaque phrase française (échantillon : accords « cette/une annonce » et participes, offre et annonce étant toutes deux féminines : aucun accord cassé repéré) ; vérification sur MariaDB (tests en SQLite) ; couverture ligne par ligne des 26 points par un test (cartographie par échantillon : description 200 dans OfferForm, cuisines dans RentalDomain + OfferApiTest, filters_subtitle dans BookingApiTest).

Bloquants : 0

Majeurs : 0

Mineurs : 2
- Les réserves « espace entre les groupes de Mon espace » et « images en galerie » ne sont consignées que dans `.ia/runs/nuit-2026-12-18/BILAN.md`, pas dans une décision `.ia/context/decisions/2026-12-18-*.md` (seules les réserves « avis en panneau » et « filtres_subtitle » y figurent). Raison et proposition sont néanmoins écrites.
- Des commentaires de `lang/fr` ont aussi été réécrits (offre → annonce) : sans effet fonctionnel, mais le périmètre « traductions seulement » est un peu large.
