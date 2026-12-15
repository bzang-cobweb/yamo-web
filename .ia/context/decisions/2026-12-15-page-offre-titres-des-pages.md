# `2026-12-15` — Pages ouvertes depuis la page d'une offre : le libellé du lien en titre, l'offre dessous

- **Type** : décision
- **Question posée** : « liens dans page offre ouvrent chacun une page avec titre : offre · xxxx sauf lien pack »
  (humain, chat du 2026-12-15).
- **Décision** : chaque page ouverte par un lien de la page d'une offre a pour titre le libellé de ce lien, et dessous,
  dans la barre, petit et gris, le titre de l'offre : « Informations », « Calendrier », « Réservations », « Messages »,
  « Avis », sous « Appartement longue durée Akwa ». Une première version, « Offre · Réservations », a été remplacée le
  même jour : « Offre » n'apprenait rien (on vient de sa page), et ne disait pas laquelle (« est-ce une bonne idée ou tu
  as une meilleure ? » → « Oui, fais-le »). Le lien « Pack » vers un pack ou son formulaire ne change pas ; quand il mène à « Tarifs » (aucun pack du compte
  avec une place), « Tarifs » a aussi le titre de l'offre dessous (« faire la même chose pour pack quand c'est tarifs »),
  par sa liste à elle, `OfferSpacePricingListing` (`offer.space.pricing`, l'offre en filtre caché). « Statistiques »,
  qui s'ouvre en panneau, a aussi le titre de l'offre sous son titre (« page offre statistiques mettre aussi le titre de
  l'offre dessous ? ») ; « Supprimer » ne change pas. La ligne sous un titre de barre est plus petite que lui (12 points,
  « sous-titre en plus petit »), partout.
- **Mécanisme** : `OfferSpaceMenu::pageSubtitle()` (le titre de l'offre dans la langue de la requête) ; les listes
  propres à la page d'une offre (`OfferSpaceBookingListing`, `OfferSpaceConversationListing`, `OfferSpaceReviewListing`)
  le servent par `subtitleFor()`, leur titre étant le libellé du lien ; la page « Informations » le sert en `subtitle` ;
  le calendrier d'une offre le servait déjà. Les listes du profil gardent leur titre, sans ligne. App : un sous-menu
  servi accepte `subtitle`, affiché dans la barre, ou sous le titre de son panneau ; `BackHeader` dessine la ligne en 12 points.
- **Prolonge** : le calendrier d'une offre (« page detail calendrier d'une offre mettre calendrier comme titre et titre
  de l'offre comme sous-titre »), dont la forme devient celle de toutes ces pages.
- **Portée** : serveur et app (nouvelle version, l'app n'étant pas déployée) ; tests `OfferSpaceApiTest`, `BookingApiTest`, `GuestReviewApiTest`,
  `OfferCalendarApiTest`.
- **Tranché par** : humain.
