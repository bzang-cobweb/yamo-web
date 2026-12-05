Remplacée en partie par : 2026-12-05-page-offre-reservations-abonnement.md (la page d'une offre)

# `2026-12-04` — « Abonnement » dans le menu d'une carte ouvre le fil d'abonnement

- **Type** : décision
- **Complète** : 2026-12-04-page-abonnement.md, 2026-12-04-abonnement-si-publie.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « le lien abonnement ouvre le détail de la notification ».
- **Ce qui est retenu** : l'entrée « Abonnement » du menu ⋮ d'une carte de « Mes offres » et de « Mes partenaires » ouvre
  le fil d'abonnement de l'offre ou du partenaire, à sa dernière notification que le compte voit (étapes, messages avec
  l'équipe, « Écrire ») ; sans notification encore (aucun abonnement pris), elle ouvre la page « Abonnement ». Le lien
  vers le fil est calculé à un seul endroit (`ExtendAction::threadPage()`), aussi pour les cartes de la page
  « Abonnement ».
- **Motif** : la demande.
- **Portée** : web : `ExtendAction`, `SubscriptionHistoryListing` ; test `SubscriptionTest`. Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat).
