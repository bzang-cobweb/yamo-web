# `2026-12-08` — Bloc « Votre avis » de la page d'une demande : la note entre parenthèses dans le titre, l'avis dessous

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « bloc votre avis: Votre avis (x/5) et en dessous l'avis », puis « plutot votre avis juste la note entre parenthèse ».
- **Ce qui est retenu** : sur la page d'une demande (`booking.{id}`), le bloc de l'avis donné s'intitule « Votre avis (4,5) » (note au format de la langue, sans « /5 » ni étoile) ; dessous, le commentaire seul, rien s'il est vide. Côté membre (avis sur l'offre) comme côté propriétaire (avis sur le voyageur).
- **Motif** : la demande.
- **Portée** : web seulement (`BookingSpaceMenu::review`). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat)
