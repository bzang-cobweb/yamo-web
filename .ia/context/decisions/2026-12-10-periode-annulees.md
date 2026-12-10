Remplacée par : 2026-12-10-periodes-par-date.md

# `2026-12-10` — « Annulées » à part dans les réservations

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10, a retenu le point 10 des améliorations (« Annulées » à part,
  comme Booking) ; exécuté en mode nuit.
- **Décision** :
  - « Mes réservations » et « Réservations reçues » ont trois boutons de période : « À venir » · « Passées » ·
    « Annulées ». « Annulées » regroupe les réservations annulées, refusées ou expirées ; elles ne sont plus dans « À
    venir » ni dans « Passées ».
  - Le filtre « Statut » ne propose que les statuts de la période choisie : « En attente », « Acceptée » sous « À
    venir » ; « Annulée », « Refusée », « Expirée » sous « Annulées » ; aucun sous « Passées » (toutes terminées).
- **Motif** : alléger « À venir » de ce qui n'aura pas lieu ; un filtre de statut qui ne mène jamais à une liste vide
  à cause de la période.
- **Portée** : serveur seulement (`Booking::PERIODS`, `scopeInPeriod`, `BookingFilters::forPeriod`,
  `FiltersBookings::filtersFor`, `ReceivedBookingListing::filtersFor` ; texte `booking.profile.period_cancelled`).
- **Corollaires** : un lien qui filtrerait « Refusée » sans période tombe sur « À venir » et ne montre rien ; aucun lien
  servi ne le fait. « Avis » de la page d'une offre ignore la période (inchangé).
- **Tranché par** : l'humain (le point), session de nuit (le contenu de « Annulées » et le statut par période).
