# `2026-12-04` — Page « Abonnement » : en note, la pastille de la carte

- **Type** : décision
- **Remplace en partie** : 2026-12-04-note-en-tete-liste.md (le contenu de la note de la page « Abonnement »)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « page abonnement reprendre le label du statut affiché dans
  les cards dans le champ note ».
- **Ce qui est retenu** : la note de l'en-tête de la page « Abonnement » est le libellé de la pastille de la carte
  (« Publiée jusqu'au … », « Publiée, expire dans 3 jours », « Expirée le … », « Pas affichée », « Brouillon » pour une
  offre ; « En ligne jusqu'au … », « En ligne, expire dans 4 jours », « En validation »… pour un partenaire). La règle de
  la pastille d'une offre quitte `OfferListing` pour `Offer::statusTagUntil()`, comme `Partner::statusTagUntil()` ; le
  contrat `Subscribable` gagne `subscriptionStatusLabel()`. La note du formulaire « Prolonger » ne change pas.
- **Motif** : la demande ; le même statut sur la carte et sur la page.
- **Portée** : web : `Offer`, `OfferListing`, `Partner`, `Subscribable`, `SubscriptionHistoryListing` ; test
  `SubscriptionTest`. Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat).
