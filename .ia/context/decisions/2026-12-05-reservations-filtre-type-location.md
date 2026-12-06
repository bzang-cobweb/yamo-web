Remplacée par : 2026-12-06-reservations-sans-type-location.md

# `2026-12-05` — « Type de location » dans les filtres des réservations reçues

Complète : 2026-12-05-filtre-sejour-visite.md

- **Type** : décision
- **Question posée** : « dans réservations offre filtres ajouter filtre type de location » (redemandée après la remarque qu'une offre n'a qu'un type de location).
- **Ce qui est retenu** : la liste des réservations reçues (`offer.bookings.received`) sert le filtre « Type de location » du domaine (`rental_type`, en puces, le même que dans « Mes réservations »), après « Séjour ou visite », **aussi depuis « Réservations » de la page d'une offre**. Il s'applique à l'offre de la demande (`Domain::applyFilters`, supprimées comprises). Un domaine sans type de location : aucun filtre.
- **Motif** : demande explicite de l'humain. Sur une offre, il ne peut garder que son propre type (les autres donnent « Aucune réservation »).
- **Portée** : `ReceivedBookingListing` ; servi, aucune version de l'app.
- **Corollaires** : `BookingApiTest` (ordre des filtres, filtrage avec et sans offre).
- **Tranché par** : humain, 2026-12-05
