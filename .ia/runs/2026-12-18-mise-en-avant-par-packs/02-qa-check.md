RAPPORT QA — 2026-12-18-mise-en-avant-par-packs
Go : oui
Base du verdict : rejoué moi-même. `ddev exec vendor/bin/phpunit` : OK, 1298 tests, 10507 assertions. OfferPromotionPackTest : OK, 3 tests, 54 assertions. Schéma MariaDB local (show columns) : offers sans featured_until ni boosted_until, avec subscription_pack_id, featured_pack_id, boosted_pack_id ; subscription_packs et subscriptions sans nouvelle colonne (aucune migration modifiée au git diff, seules les deux nouvelles sont non suivies) ; migrations 101200 et 101300 "Ran". down() lus : 101200 supprime les deux FK/colonnes ; 101300 recrée les deux dates nullables indexées. grep featured_until/boosted_until : plus aucun usage sur les offres hors clés de traduction (labels du back-office) et tests ; Partner intact. Régressions : les endroits restants sur subscription_pack_id/'offer' sont soit les packs de publication, soit le chemin partenaire (OwnsPack), soit des migrations historiques ; la lecture des membres passe par la colonne du type (SubscribableTypes::column).
Ne couvre pas : parcours en navigateur/app mobile ; MariaDB pour l'ordre par fin de pack (tests en SQLite) ; rollback réel des migrations (non lancé, consigne) ; seeder DemoSeeder non exécuté (lu seulement) ; revue de style/analyse statique ; traductions de/en relues partiellement ; queue:restart non vérifié.

Bloquants : 0

Majeurs : 0

Mineurs : 3
- Critère « prolonger un pack de mise en avant prolonge ses annonces » sans test dédié : vrai par construction (SubscriptionPack::extend, syncMembers vide, annonces lisent le pack) mais non rejoué.
- Ordre « fin la plus lointaine d'abord » (Offer::scopeOrderByPromotionEnd, sous-requête corrélée) validé en SQLite seulement ; à vérifier sur MariaDB (cf. mémoire tests SQLite/MariaDB).
- Les clés de traduction offer.featured_until / boosted_until servent encore de labels aux colonnes de pack (OfferForm.php:253,258 ; OfferTable.php:69,73) : nom trompeur, sans effet.
