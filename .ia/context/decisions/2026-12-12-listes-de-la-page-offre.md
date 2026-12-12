# `2026-12-12` — Les listes de la page d'une offre ont leur propre nom

- **Type** : décision
- **Question posée** : « les messages depuis une offre gardent les filtres des messages du lien principal et
  inversément » (humain, chat du 2026-12-12).
- **Constat** : l'app garde les filtres choisis par nom de liste, tant qu'elle est ouverte. « Messages » de la page
  d'une offre et « Messages » du profil ouvraient la même liste (`conversations`) : le filtre caché de l'offre et les
  choix de l'un restaient dans l'autre. « Réservations » et « Avis » avaient le même défaut.
- **Décision** : la page d'une offre ouvre trois listes à elle, sous-classes sans autre changement de celles du profil :
  `offer.space.messages` (`OfferSpaceConversationListing`, de « Messages »), `offer.space.bookings`
  (`OfferSpaceBookingListing`, de « Réservations reçues »), `offer.space.reviews` (`OfferSpaceReviewListing`, de
  « Avis clients »). Mêmes titres, filtres, cartes ; filtres gardés à part.
- **Motif** : la demande ; une correction serveur, sans changer l'app (la règle « filtres par nom de liste » reste
  celle de l'app, décision 2026-11-19-contrat-filtres-vitrine).
- **Portée** : `Modules/Offer/app/Lists/OfferSpace*Listing.php`, `OfferServiceProvider`, `OfferSpaceMenu::page`.
- **Corollaires** : les filtres de la page d'une offre sont partagés entre les pages de plusieurs offres, mais le lien
  pose l'offre à chaque ouverture (`setFilterValues` remplace les valeurs). Le compteur « N réservations en attente »
  d'une carte de « Mes offres », qui pose aussi l'offre, ouvre `offer.space.bookings` pour la même raison.
- **Tranché par** : humain (constat) ; session (la correction).
