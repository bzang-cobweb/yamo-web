# `2026-12-04` — « Abonnement » dans le menu d'une carte, seulement une fois publié

- **Type** : décision
- **Complète** : 2026-12-04-page-abonnement.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04, après la question sur la logique validation et abonnement
  des partenaires : « en fait l'affichage mes partenaires cards est juste tout comme mes offres, le lien abonnement doit
  être juste être disponible si offre publiée et si partenaire en ligne ». La logique actuelle (validation, période
  gratuite, abonnement) est gardée.
- **Ce qui est retenu** : l'entrée « Abonnement » du menu ⋮ d'une carte de « Mes offres » et de « Mes partenaires » n'est
  proposée que pour une offre publiée ou un partenaire publié (validé) : pas pour un brouillon, une offre archivée, un
  partenaire en validation ou refusé. Le contrat `Subscribable` déclare `isPublishedForDisplay()`.
- **Motif** : la demande ; un abonnement n'a de sens que pour ce qui est publié.
- **Portée** : web : `ExtendAction`, `Subscribable` ; tests `SubscriptionTest`, `MyPartnerApiTest`. Rien dans l'app.
- **Tranché par** : l'humain.
