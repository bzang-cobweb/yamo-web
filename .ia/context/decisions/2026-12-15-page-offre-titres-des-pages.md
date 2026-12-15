# `2026-12-15` — Pages ouvertes depuis la page d'une offre : « Offre · … » en titre

- **Type** : décision
- **Question posée** : « liens dans page offre ouvrent chacun une page avec titre : offre · xxxx sauf lien pack »
  (humain, chat du 2026-12-15).
- **Décision** : chaque page ouverte par un lien de la page d'une offre a pour titre « Offre · » suivi du libellé de ce
  lien : « Offre · Informations », « Offre · Calendrier » (le titre de l'offre reste dessous), « Offre · Réservations »,
  « Offre · Messages », « Offre · Avis ». Le lien « Pack » garde sa cible et son titre. « Statistiques » et « Supprimer »
  s'ouvrent en panneau, pas en page : leur titre ne change pas.
- **Mécanisme** : un seul assembleur, `OfferSpaceMenu::pageTitle()` (« Offre », `offer::offer.singular`, puis le
  libellé) ; les listes propres à la page d'une offre (`OfferSpaceBookingListing`, `OfferSpaceConversationListing`,
  `OfferSpaceReviewListing`) le servent par `titleFor()` ; le calendrier d'une offre (`OfferCalendar::month()`) et la
  page « Informations » (`OfferSpaceMenu::information()`) aussi. Les listes du profil gardent leur titre.
- **Remplace** : sur le titre seul, « Calendrier » en titre du calendrier d'une offre (« page detail calendrier d'une
  offre mettre calendrier comme titre ») et « Réservations » (décision 2026-12-12-titre-reservations-recues).
- **Portée** : serveur seulement ; tests `OfferSpaceApiTest`, `BookingApiTest`, `GuestReviewApiTest`,
  `OfferCalendarApiTest`.
- **Tranché par** : humain.
