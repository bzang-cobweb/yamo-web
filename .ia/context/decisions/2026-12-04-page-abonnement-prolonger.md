# `2026-12-04` — « Prolonger » en bas de la page « Abonnement »

- **Type** : décision
- **Complète** : 2026-12-04-page-abonnement.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « ajouter un bouton prolonger dans la page abonnement si
  les conditions sont réunies ».
- **Ce qui est retenu** : le bouton fixe en bas de la page « Abonnement » (`footer`), « Prolonger », ouvre l'écran des
  abonnements proposés. Les conditions sont celles de la carte, en un seul endroit (`ExtendAction::record()`) : la règle
  `extend` (publié, dans ses derniers jours, fini ou sans dates, sans abonnement en attente) et au moins un abonnement
  proposé. Sinon, pas de bouton.
- **Motif** : la demande.
- **Portée** : web : `SubscriptionHistoryListing::footerFor()`, `ExtendAction` ; test `SubscriptionTest`. Rien dans
  l'app (le bouton fixe d'une liste est déjà géré).
- **Tranché par** : l'humain (demande dans le chat).
