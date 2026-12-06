# `2026-12-06` — Plus de « Type de location » dans les filtres des réservations reçues

Remplace : 2026-12-05-reservations-filtre-type-location.md

- **Type** : décision
- **Question posée** : « mes offres -> réservations filtres enlever le filtre type de location ».
- **Ce qui est retenu** : la liste des réservations reçues (`offer.bookings.received`) ne sert plus le filtre « Type de location », ni depuis la page d'une offre, ni sans offre choisie. Restent : statuts, période, « Séjour ou visite » (sans offre choisie), offre cachée.
- **Motif** : demande de l'humain ; une offre n'a qu'un type de location, le filtre n'apportait rien.
- **Portée** : `ReceivedBookingListing` ; servi, aucune version de l'app. « Mes réservations » garde le sien.
- **Corollaires** : `BookingApiTest` (ordre des filtres, absence du filtre).
- **Tranché par** : humain, 2026-12-06
