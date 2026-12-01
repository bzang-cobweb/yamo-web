Remplace en partie : 2026-11-30-favoris-sans-recherche.md (« Mes réservations » gardait son bouton)

# `2026-12-01` — « Mes réservations » n'a plus de bouton « Rechercher une offre »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « enlever le bouton rechercher une offre dans mes
  réservations ».
- **Ce qui est retenu** : `BookingListing` (`offer.bookings`) ne sert plus de pied de page. Plus aucune liste ne sert
  « Rechercher une offre » : le texte `offer::booking.profile.search_home` est retiré (fr, en, de). La Recherche reste
  un onglet.
- **Motif** : la demande.
- **Portée** : web (`BookingListing`, textes `booking`, `BookingApiTest`).
- **Tranché par** : l'humain (demande dans le chat)
