# `2026-12-10` — Refuser une réservation : l'action dans la barre, le client en tête, message obligatoire

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « formulaire pour refuser une réservation de visite,
  refuser la visite comme titre du panel et champ avatar pour le client et on garde les dates et le label du bouton est
  confirmer », « le message est obligatoire quand on refuse une visite ou un séjour », « utiliser le bouton rouge comme
  annuler dans formulaire refuser ».
- **Décision** :
  - Barre : « Refuser la visite » / « Refuser le séjour ».
  - En tête : le client (sa photo selon sa confidentialité, son nom), puis le titre de l'offre et les dates dessous,
    comme dans les panneaux d'avis ; plus de titre à part.
  - Bouton « Confirmer », rouge (destructif), comme « Annuler ».
  - Le message de refus est obligatoire, dans ce formulaire et pour toute réponse « refuser » (`offer.booking.answer`,
    `POST /api/v1/bookings/{booking}/answer`).
- **Motif** : la demande ; le client sait pourquoi.
- **Portée** : serveur seulement (`BookingRefuseForm`, `BookingAnswerForm` `requiredWhen`, textes
  `booking.profile.refuse_panel` et `refuse_confirm`).
- **Tranché par** : l'humain.
