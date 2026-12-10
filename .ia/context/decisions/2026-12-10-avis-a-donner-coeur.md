# `2026-12-10` — « Avis à donner » : le cœur des favoris à la place du statut

Complète : 2026-12-10-avis-filtre-en-haut.md

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « avis à donner, enlever le statut et le remplacer par le
  bouton favoris ».
- **Décision** : les cartes de « Avis à donner » sont celles d'une réservation sans la pastille de statut (elles sont
  toutes terminées) ; à sa place, sur la photo, le cœur des favoris comme sur les cartes d'offres, jamais sur ses propres
  offres (côté annonceur, ni statut ni cœur). Le reste de la carte ne change pas ; « Mes réservations » garde son statut.
- **Où** : `BookingItem::make(withStatus: false)`, `MyReviewsListing::item` (vue `pending`).
- **Portée** : web seulement.
- **Tranché par** : l'humain
