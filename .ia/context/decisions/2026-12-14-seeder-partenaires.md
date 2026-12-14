# `2026-12-14` — Seeder des abonnements de partenaires ; essai et payant de même durée

- **Type** : décision
- **Question posée** : (demande) « faire aussi un seeder pour abonnement partenaire à : 0 fcfa essai gratuit 6 mois,
  1 mois 2000 fcfa, proposer jusqu'à 12 mois » ; puis « 1, 3, 6 et 12 mois », « mettre 3 mois à 5000 fcfa », le tableau
  « avec 6 mois à 7500 » et « mettre 12 mois à 10000 ».
- **Réponse de l'humain** : ces messages.
- **Ce qui est retenu** : `PartnerPlanSeeder` (Cameroun), appelé par `SubscriptionDatabaseSeeder` : essai gratuit de
  6 mois, une seule fois ; 1, 3, 6, 12 mois à 2 000, 5 000, 7 500, 10 000 FCFA (2 000, 1 667, 1 250, 833 FCFA par
  mois). Pour qu'un essai et un payant aient la même durée, l'unicité des formules
  porte aussi sur le prix (migration `allow_free_and_paid_plans_of_same_duration`) ; le back-office la vérifie parmi
  les formules du même genre (gratuites ou payantes). Les deux seeders passent par `PlanSeeding::put`. Une formule
  gratuite de partenaire s'affiche « Essai gratuit » sur « Tarifs » et dans « Prolonger ».
- **Motif** : retrouver la grille sur une base neuve.
- **Portée** : `Modules/Subscription/database/seeders`, `SubscriptionForm`, `SubscriptionPricingListing`,
  `SubscriptionExtendForm`.
- **Corollaires** : la réduction croît avec la durée (−17 %, −38 %, −58 %).
- **Tranché par** : l'humain
