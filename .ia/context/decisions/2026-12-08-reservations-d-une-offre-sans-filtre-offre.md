# `2026-12-08` — « Réservations » d'une offre : pas de filtre « Offre »

Remplace (en partie) : 2026-12-08-filtre-offre-reservations.md (« ouverte depuis la page d'une offre, celle-ci y est
déjà choisie »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « enlever le filtre offre dans liste réservations d'une
  offre ».
- **Ce qui est retenu** : ouverte avec une offre (« Réservations » de la page d'une offre), la liste des demandes reçues
  garde l'offre en champ caché ; le filtre « Offre » ne s'affiche que sur la liste de toutes ses réservations.
- **Motif** : la demande ; la liste est déjà celle d'une offre.
- **Portée** : web seulement (`ReceivedBookingListing::filtersFor`). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat)
