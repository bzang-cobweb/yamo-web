# `2026-12-05` — Filtre « Séjour ou visite » dans « Demandes » et « Mes réservations »

Remplace : 2026-11-21-reservations-filtre-type.md (en partie : le retrait du filtre séjour / visite de « Mes réservations »)

- **Type** : décision
- **Question posée** : « est-ce qu'on peut filtrer les réservations visite et séjour ? », puis « oui, ajoute le filtre dans demandes et mes réservations ».
- **Ce qui est retenu** : un filtre « Séjour ou visite » (`booking_type`, interrupteur Tous / Séjour / Visite, Tous par défaut) sur le type de la demande (`bookings.type`), servi par `BookingFilters::bookingType()` et appliqué par `applyBookingType()` :
  - « Demandes » (`offer.bookings.received`), après « Période », **seulement sans logement choisi** (`visibleWhen('offer', [''])`) : un logement ne reçoit qu'un type de demande (meublé : séjour, sinon visite), donc pas sur « Réservations » de la page de l'offre ;
  - « Mes réservations » (`offer.bookings`, trait `FiltersBookings`), après « Période ».
- **Motif** : demande explicite de l'humain, qui revient sur le retrait du 2026-11-21 (« doublon du type de location ») ; texte et filtre servis, aucune version de l'app.
- **Portée** : `BookingFilters`, `ReceivedBookingListing`, `FiltersBookings` ; texte `offer::booking.profile.filter_booking_type` (fr « Séjour ou visite », en, de).
- **Corollaires** : `BookingApiTest::test_requests_and_my_bookings_filter_stays_and_visits` ; ordres des filtres mis à jour dans `BookingApiTest`.
- **Tranché par** : humain, 2026-12-05
