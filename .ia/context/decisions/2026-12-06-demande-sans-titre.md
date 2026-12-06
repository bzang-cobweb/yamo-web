# `2026-12-06` — Le formulaire de demande sans le titre de l'offre

Remplace : 2026-11-21-titre-offre-reservation.md

- **Type** : décision
- **Question posée** : « enlever le titre du formulaire de demande », précisé : « j'ai dit le titre du formulaire pas le titre du panel ».
- **Ce qui est retenu** : le panneau de la demande garde son titre (« Réserver », « Demander une visite », « Demander ») ; le titre de l'offre (« Studio meublé à Bonanjo »), affiché en tête du formulaire, est retiré (`subtitle` à `null`).
- **Motif** : demande de l'humain.
- **Portée** : `OfferBookingForm::subtitle`, `BookingApiTest`.
- **Tranché par** : humain, 2026-12-06
