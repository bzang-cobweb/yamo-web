# `2026-12-11` — Les instructions d'arrivée dans le rappel de la veille

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-11 : « mets les instructions d'arrivée dans le rappel de la
  veille ».
- **Décision** :
  - Le rappel de la veille du **client** (séjour ou visite acceptés), quand l'offre a des instructions d'arrivée : dans
    l'e-mail, une ligne « Instructions d'arrivée : … » avec le texte entier ; dans le SMS, seulement « Les instructions
    d'arrivée sont dans l'app. » (un digicode n'a pas à passer par SMS).
  - Rien de plus dans le rappel de l'hôte (ce sont ses instructions), ni sans instructions.
  - Le fil de la réservation ne change pas : les instructions sont sur la page, dans le bloc « Arrivée ».
- **Motif** : la demande ; le bon moment, comme Airbnb.
- **Portée** : serveur seulement (`BookingReminder` ; textes `booking.notify.reminder.arrival` et `sms_arrival`).
- **Tranché par** : l'humain (la demande), session (l'e-mail en entier, le SMS en renvoi).
