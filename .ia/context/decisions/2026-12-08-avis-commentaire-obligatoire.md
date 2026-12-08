# `2026-12-08` — Le commentaire est obligatoire dans un avis, des deux côtés

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « rendre le commentaire obligatoire quand on donne son
  avis ».
- **Ce qui est retenu** : l'avis d'un membre sur une offre l'exigeait déjà ; l'avis du propriétaire sur son voyageur
  (« Laisser / Modifier votre avis », `BookingReviewGuestForm`) l'exige aussi, servi `required` et validé par
  `GuestReviewRequest` (422 sans commentaire). Les avis déjà donnés sans commentaire restent.
- **Motif** : la demande.
- **Portée** : web seulement. Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat)
