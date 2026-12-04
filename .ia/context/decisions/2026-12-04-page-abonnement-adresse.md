# `2026-12-04` — Page « Abonnement » d'une offre : l'adresse en sous-titre

- **Type** : décision
- **Remplace en partie** : 2026-12-04-page-abonnement-sous-titre.md (la page ; le formulaire « Prolonger » garde le titre
  composé)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « page abonnement pour une offre mettre plutot l'adresse
  comme sous-titre ».
- **Ce qui est retenu** : en tête de la page « Abonnement » d'une offre, sous son titre, son adresse comme sur sa carte
  de « Mes offres » (« Rue Njo-Njo 12, 00237 Douala », sans le pays) ; un partenaire, rien. La règle de l'adresse quitte
  `OfferListing` pour `Offer::addressLine()` ; le contrat `Subscribable` gagne `subscriptionLocation()`.
- **Motif** : la demande.
- **Portée** : web : `Offer`, `OfferListing`, `Partner`, `Subscribable`, `SubscriptionHistoryListing` ; test
  `SubscriptionTest`. Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat).
