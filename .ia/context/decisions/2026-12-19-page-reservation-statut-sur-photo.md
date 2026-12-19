# `2026-12-19` — Page d'une réservation : le statut sur la photo, en haut à gauche

- **Type** : décision
- **Question posée** : « réservation page déplacer la pastille sur l'image en haut à gauche ».
- **Ce qui est retenu** : sur la page d'une réservation (`BookingSpaceMenu`, en-tête avec les photos de l'offre), la
  pastille du statut (ou « Répondre sous 18 h » qui la remplace) est servie en `image_tag`, posée sur la photo en haut à
  gauche comme sur la page d'une annonce (décision 2026-12-18-page-annonce-statut-sur-photo) ; l'échéance d'une
  réservation acceptée reste dessous (`tags`). La page courte du calendrier (photo du membre) ne change pas.
- **Portée** : web (`BookingSpaceMenu`). App : aucun changement (`image_tag` existe déjà).
- **Tranché par** : humain
