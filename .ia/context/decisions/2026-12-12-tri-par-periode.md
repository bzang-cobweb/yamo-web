# `2026-12-12` — Réservations triées selon la période, pour l'hôte et le voyageur

Remplace : 2026-12-02-reservations-tri-arrivee.md

- **Type** : décision
- **Question posée** : « dans réservations à venir pourquoi une visite du 17 décembre vient avant une visite du 13 ? »,
  puis « applique le tri par période des deux côtés » (humain, chat du 2026-12-12).
- **Constat** : « Réservations reçues » (et les listes de la page d'une offre) étaient triées par date de demande, la
  plus récente en premier ; « Mes réservations », par groupe (en cours d'abord) puis par arrivée.
- **Décision** : une seule règle, `BookingFilters::orderByPeriod`, pour l'hôte et le voyageur :
  « Aujourd'hui » et « À venir », la date de début la plus proche en premier ; « Passées », la plus récente en premier ;
  quel que soit le statut. À date égale, l'ordre de création.
- **Motif** : la demande ; une liste par période se lit dans l'ordre du calendrier.
- **Portée** : `BookingFilters::orderByPeriod`, `constrain` de `FiltersBookings` (« Mes réservations ») et de
  `ReceivedBookingListing` (et `offer.space.bookings`). Le tri est posé dans `constrain` : les filtres s'appliquent dans
  un groupe `where`, où un ordre se perd. Sur des colonnes (`check_in`, `id`) pour la pagination par curseur (vérifiée
  au-delà d'une page).
- **Corollaires** : une réservation refusée ou expirée à venir est rangée à sa date, parmi les autres. « Avis »
  (`MyReviewsListing`) garde son ordre propre.
- **Tranché par** : humain.
