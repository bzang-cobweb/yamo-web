# `2026-12-02` — Fiche d'une offre : tous les avis dans un panneau, servi

- **Type** : décision
- **Complète** : 2026-11-25-liste-avis-generique.md
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « page détail d'une offre ouvrir la liste des avis dans un
  panel » ; proposition : le serveur dit comment l'ouvrir ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** : la section des avis de la fiche sert `reviews.all_panel` (`{name: 'offer.reviews', title:
  'Avis'}`) ; « Voir tous les avis » ouvre alors ce panneau (`ActionPanel`, liste `offer.reviews`) à sa hauteur
  maximale, titré « Avis ». Absent, ou un panneau que l'app ne connaît pas : la page `/offers/[id]/reviews`, comme
  avant.
- **Motif** : la demande ; le choix page ou panneau reste au serveur.
- **Portée** : web (`OfferDetailResource`, `OfferReviewApiTest`) ; app (`OfferReviews`, types, test).
- **Tranché par** : l'humain (accord dans le chat)
