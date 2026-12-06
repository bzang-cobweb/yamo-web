Remplacée (en partie) par : 2026-12-06-demande-meublee-hauteur-max.md

# `2026-12-06` — Formulaire de demande : panneau à la hauteur de ses champs

- **Type** : décision
- **Question posée** : « page publique offre, ouvrir formulaire demande avec hauteur adaptée ».
- **Ce qui est retenu** : le formulaire « Réserver » / « Demander une visite » (`offer.booking`), ouvert en panneau depuis la fiche publique d'une offre, sert `fit_content` : le panneau prend la hauteur de ses champs (au plus la taille maximale, au-delà il défile), comme les formulaires de réponse, de refus, d'annulation et d'avis.
- **Motif** : demande de l'humain.
- **Portée** : `OfferBookingForm::fitsContent()` ; capacité déjà dans l'app (2026-12-01-panneau-hauteur-servie) : servi, aucune version de l'app.
- **Corollaires** : `BookingApiTest` (`fit_content` du formulaire).
- **Tranché par** : humain, 2026-12-06
