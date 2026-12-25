Remplacée (en partie) par : 2026-12-25-annulation-jusqu-a-la-veille.md

# `2026-12-10` — Formulaires de réservation : la règle d'annulation en note

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « dans formulaire envoyer, modifier et éditer une
  réservation mettre comme note la règle pour annuler ».
- **Décision** : en note grise sous l'en-tête des formulaires « Réserver » / « Réserver une visite » et « Modifier »,
  la règle d'annulation, d'après le réglage du back-office : « Vous pourrez l'annuler jusqu'à 48 heures avant
  l'arrivée. » (« … la visite », « … l'arrivée ou la visite » quand l'offre propose les deux) ; réglé à 0 : « Vous
  pourrez l'annuler jusqu'à la veille de l'arrivée. ».
- **Motif** : la demande ; savoir avant d'envoyer jusqu'à quand on peut se dédire.
- **Portée** : serveur seulement (`OfferBookingForm::description`, hérité par `BookingEditForm` ; textes
  `booking.form.cancel_rule*`). La règle elle-même ne change pas (`Booking::isTooLateToCancel`).
- **Tranché par** : l'humain.
