Remplacée en partie par : 2026-12-04-page-abonnement-note-statut.md (le contenu de la note de la page « Abonnement »)

# `2026-12-04` — Une note dans l'en-tête des listes ; la fin d'affichage en note sur la page « Abonnement »

- **Type** : décision
- **Complète** : 2026-12-04-page-abonnement.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « toujours utiliser le champ note pour la date de fin » ;
  la liste n'ayant pas de note, l'ajout d'une capacité dans l'app a été présenté, puis accepté (« Oui, ajoute-le »).
- **Ce qui est retenu** : l'en-tête d'une liste (`headingFor()`) peut porter une `note`, affichée sous le titre et le
  sous-titre, centrée, dans la couleur de la note d'un formulaire. La page « Abonnement » y met la fin d'affichage
  (« En ligne jusqu'au … », « Publiée jusqu'au … », « Plus affiché pour l'instant. »), plus en sous-titre. Comme dans
  le formulaire « Prolonger » : la date de fin est toujours une note.
- **Motif** : la demande ; une capacité générique, servie par le serveur (règle serveur-d-abord, accord de l'humain).
- **Portée** : web : `Listing::headingFor()` (doc), `ListingResource` (type), `SubscriptionHistoryListing` ; test
  `SubscriptionTest`. App : `ListDefinition.heading.note`, `ProfileListScreen` ; test `ProfileListScreen.test`. Une app
  pas encore redéployée n'affiche pas la note (ni la date).
- **Tranché par** : l'humain.
