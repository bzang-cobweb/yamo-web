# `2026-12-08` — Filtre « Offre » toujours visible dans « Mes réservations » et dans « Réservations »

Remplace (en partie) : 2026-11-26-ville-et-logement-apres-region.md (le logement n'apparaissait qu'une région choisie),
2026-11-21-demandes-filtre-logement-cache.md (le logement en champ caché dans les demandes reçues)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « dans la liste réservations, ajouter le filtre bien »,
  précisé : « Pour mes réservations : liste uniquement les offres qu'il a réservé même si pas de région. Pour
  réservations : liste uniquement ses offres qui sont réservées (dans bookings) » et « le filtre offre ».
- **Ce qui est retenu** : un même filtre « Offre » (`BookingFilters::offer`), liste déroulante avec recherche, photo
  et titre de carte, des offres du pays courant, toujours visible :
  - « Mes réservations » : les offres qu'il a réservées, même sans région choisie (la ville, elle, attend toujours une
    région) ;
  - « Réservations » (demandes reçues) : ses offres qui ont au moins une demande ; ouverte depuis la page d'une offre,
    celle-ci y est déjà choisie. « Avis » de la page d'une offre garde son offre en champ caché.
- **Motif** : la demande.
- **Portée** : web seulement (`BookingFilters`, `FiltersBookings`, `ReceivedBookingListing`). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat)
