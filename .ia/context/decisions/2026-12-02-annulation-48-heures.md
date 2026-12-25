Remplacée (en partie) par : 2026-12-25-annulation-jusqu-a-la-veille.md
Remplacée (en partie) par : 2026-12-11-regle-d-annulation-par-offre.md

# `2026-12-02` — Une réservation acceptée s'annule jusqu'à 48 heures avant l'arrivée

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « quand est-ce qu'on peut annuler une demande ? » ;
  constat : une demande acceptée s'annulait jusqu'à la veille ; puis « mettre un délai de 48h réglable dans le
  back-office ».
- **Ce qui est retenu** :
  - Réglage du back-office « Délai d'annulation d'une réservation » (`settings.cancel_notice_hours`, en heures, 0 à
    720, vide : 48, `Setting::cancelNoticeHours()`), migration `2026_12_02_210000`.
  - `Booking::isTooLateToCancel()` : une demande acceptée ne s'annule plus à moins de ce délai avant le début du jour
    d'arrivée (ou de visite), ni ce jour atteint ; à 0, jusqu'à la veille comme avant. Une demande en attente s'annule
    toujours (tant qu'elle n'a pas expiré).
  - Refus : « Une réservation acceptée ne peut plus être annulée à moins de 48 heures de l'arrivée. » (fr/en/de,
    `offer::booking.cancel_too_late`). « Annuler » disparaît de la page de la demande, servi selon `isCancellable()`.
- **Motif** : protéger les propriétaires des annulations de dernière minute.
- **Portée** : web (`Setting`, `SettingResource`, migration, `Booking`, `BookingPolicy`, textes, `BookingApiTest`).
  Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat) ; le point de départ (début du jour d'arrivée) et l'exemption des
  demandes en attente : décidé seul.
