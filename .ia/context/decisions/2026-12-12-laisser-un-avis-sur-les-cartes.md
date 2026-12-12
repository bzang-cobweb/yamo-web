# `2026-12-12` — « Laisser un avis » sur les cartes des séjours passés

Remplace : 2026-12-02-reservations-avis-sur-la-page.md

- **Type** : décision
- **Question posée** : « ajoute laisser un avis sur les cartes passées » (humain, chat du 2026-12-12).
- **Décision** : sur la carte d'un séjour passé, un bouton ouvre le formulaire de l'avis dans un panneau, quand
  l'avis peut être donné, selon la même règle que le bouton de la page de la réservation (`BookingSpaceMenu::reviewButton`) :
  - « Mes réservations » (voyageur) : « Laisser un avis », sur l'offre ;
  - « Réservations reçues » et ses variantes (hôte) : « Laisser votre avis », sur le voyageur, une fois l'avis du
    voyageur donné.
  Sur le calendrier, la carte garde ce seul bouton d'avis (pas de doublon avec les boutons de la page).
- **Motif** : la demande ; l'avis à donner se voyait seulement dans « Avis ».
- **Portée** : `BookingSpaceMenu::addReviewAction`, `BookingListing::item`, `ReceivedBookingListing::item`,
  `OfferCalendar::cards` ; les deux listes chargent leurs avis d'avance. Serveur seulement (boutons de carte servis).
- **Tranché par** : humain.
