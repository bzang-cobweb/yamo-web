# `2026-12-14` — Formules par prix croissant

- **Type** : décision
- **Question posée** : (demande) « mettre l'offre gratuite en premier, donc ordonner par prix croissant ».
- **Réponse de l'humain** : la demande elle-même.
- **Ce qui est retenu** : les formules proposées se rangent du moins cher au plus cher, le gratuit d'abord, puis par
  durée et nombre d'offres (`Subscription::scopeOfferedFor`) : sur « Tarifs » et dans « Prolonger », pour les offres et
  les partenaires (une seule règle).
- **Motif** : l'essai gratuit en tête.
- **Portée** : `Subscription::scopeOfferedFor` ; `SubscriptionPricingListing::query` et `SubscriptionService::plansFor`
  la suivent.
- **Corollaires** : remplace « la plus courte d'abord » (décision 2026-12-04-formules-abonnement) ; les packs d'un
  compte restent avant les formules dans « Prolonger ».
- **Tranché par** : l'humain ; l'application à « Prolonger » et aux partenaires, la session
