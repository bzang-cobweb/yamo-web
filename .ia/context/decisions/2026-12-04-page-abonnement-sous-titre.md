Remplacée en partie par : 2026-12-04-page-abonnement-adresse.md (le sous-titre de la page)

# `2026-12-04` — Page « Abonnement » et formulaire « Prolonger » d'une offre : le titre composé en sous-titre

- **Type** : décision
- **Complète** : 2026-12-04-page-abonnement.md, 2026-12-04-note-en-tete-liste.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « Pour une offre, mettre le titre composé comme champ
  sous titre de la page », puis « faire la même chose pour le formulaire abonnement d'une offre ».
- **Ce qui est retenu** : en tête de la page « Abonnement », sous le nom, le sous-titre est le titre composé de l'offre
  (« Location meublée · Studio · Douala », `OfferCardTitle`) ; un partenaire n'en a pas. La fin d'affichage reste en
  note. De même dans le formulaire « Prolonger » (`subtitle()`), sous le nom en titre. Le contrat `Subscribable` gagne `subscriptionSubtitle()`.
- **Motif** : la demande.
- **Portée** : web : `Subscribable`, `Offer`, `Partner`, `SubscriptionHistoryListing`, `SubscriptionExtendForm` ; test `SubscriptionTest`. Rien
  dans l'app.
- **Tranché par** : l'humain (demande dans le chat).
