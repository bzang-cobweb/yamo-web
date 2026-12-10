Remplace (en partie) : 2026-12-10-vue-aujourd-hui-hote.md

# `2026-12-11` — Le titre des listes de réservations dit la période

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-11 : « x réservations aujourd'hui, x réservations à venir,
  x réservations passées, sur aujourd'hui seulement x arrivée, x départ, x en cours ».
- **Décision** :
  - Sous les boutons, « Mes réservations » et « Réservations reçues » titrent selon la période choisie (ou celle par
    défaut) : « 3 réservations aujourd'hui », « 21 réservations à venir », « 17 réservations passées » (« Aucune
    réservation … » à 0).
  - Le résumé de l'hôte, sans le préfixe « Aujourd'hui : », seulement sous « Aujourd'hui » : « 1 arrivée · 1 départ ·
    1 en cours » ; rien sous « À venir » ni « Passées ».
  - Depuis la page d'une offre, les titres ne changent pas (« 3 réservations », « 1 séjour terminé »).
- **Motif** : la demande ; le titre confirme ce que montre la liste.
- **Portée** : serveur seulement (`BookingFilters::periodOf` et `countTitle`, `BookingListing::headingFor`,
  `FiltersBookings::defaultPeriod`, `ReceivedBookingListing::headingFor` ; textes `booking.profile.period_count.*`,
  `booking.profile.today.summary`).
- **Tranché par** : l'humain.
