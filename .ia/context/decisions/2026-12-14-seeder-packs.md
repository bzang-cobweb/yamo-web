# `2026-12-14` — Seeder des packs d'offres

- **Type** : décision
- **Question posée** : (demande) « en faire un seeder » des packs insérés en base locale.
- **Réponse de l'humain** : la demande elle-même.
- **Ce qui est retenu** : `OfferPackSeeder` (module Subscription), appelé par `SubscriptionDatabaseSeeder`, lui-même
  ajouté à `DatabaseSeeder` : pour le Cameroun, un pack gratuit de 10 offres pendant 6 mois, une seule fois, et des
  packs d'un mois de 1, 5, 10 et 20 offres à 500, 1 500, 2 000 et 3 000 FCFA. Rejouable (même durée et taille : remis à
  ces valeurs) ; il ne désactive pas les autres formules ; sans le Cameroun, rien.
- **Motif** : retrouver la grille validée dans le chat du 2026-12-14 sur une base neuve.
- **Portée** : `Modules/Subscription/database/seeders`, `database/seeders/DatabaseSeeder.php`.
- **Corollaires** : les formules de partenaires ne sont pas semées.
- **Tranché par** : l'humain ; le périmètre (Cameroun, offres seulement, sans désactiver), la session
