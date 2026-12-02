# `2026-12-02` — « Mes offres » : « Ajouter » dans le menu ⋮ du haut, plus de bouton en bas

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « page mes offres, enlever le bouton ajouter un
  dropdown 3 petits points avec le lien ajouter ».
- **Ce qui est retenu** :
  - `OfferListing` (`offer.mine`) ne sert plus de pied de page ; son menu ⋮ de la barre du haut (`headerActionsFor`)
    sert une entrée « Ajouter » (`offer::offer.add_in_menu`, fr/en/de), aux mêmes conditions que l'ancien bouton (pas
    proposé à qui ne peut pas créer, ni au-delà d'une offre quand le domaine l'impose ; pas encore identifié :
    « Identifiez-vous pour ajouter », vers l'identification).
  - L'entrée ouvre la page du formulaire, comme avant (il est long, à étapes) : une entrée du menu ⋮ peut désormais
    porter un écran (`link`, `Listing::headerAction(link:)`), à côté d'un formulaire en panneau (`form`) ou d'un envoi
    (`submission`). Côté app, `ProfileListScreen` ouvre la page d'un formulaire servi (`/profile/{form}`) ou un écran
    de l'app.
- **Motif** : la demande ; page ou panneau choisis par le serveur (règle `serveur-d-abord`).
- **Portée** : web (`packages/form` `Listing`, `ListingResource` ; `OfferListing`, textes `offer`, `OfferApiTest`) ;
  app (`ProfileListScreen`, son test).
- **Tranché par** : l'humain (demande dans le chat) ; la page plutôt que le panneau : décidé seul.
