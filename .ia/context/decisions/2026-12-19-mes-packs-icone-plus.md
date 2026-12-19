# `2026-12-19` — « Mes packs » : un « + » dans la barre du haut pour prendre un pack

- **Type** : décision
- **Question posée** : « dans page réservation il y a icon message dans l'entête, faire pareil pour mes packs avec une
  icon + pour prendre un nouveau pack » ; les listes ne savaient pas afficher d'icône dans la barre : changement de
  l'app (recommandé : oui) ; le bouton du bas (recommandé : le retirer).
- **Réponse de l'humain** : « Oui, dans l'app », « Le retirer ».
- **Ce qui est retenu** :
  - Une liste peut servir `bar_action` (`Listing::barActionFor()`), comme une page : une icône ronde dans la barre du
    haut, à gauche du menu ⋮, qui fait ce que le serveur décrit (formulaire en panneau, écran, liste). L'app la dessine
    avec le même composant que la page (`BarAction`, partagé).
  - « Mes packs » sert « + » (`plus` / `add`), libellé « Prendre un nouveau pack » (ou « Voir les packs » sans pack),
    qui ouvre « Les packs » dans un panneau ; plus de bouton en bas.
  - Puis « faire pareil » pour « Annonces du pack » (« Ajouter des annonces », en panneau), « Mes partenaires »
    (« Ajouter un partenaire », en page) et « Mes annonces » (« Ajouter une annonce », en page ; sans identification,
    l'identification dans sa modale) : leur bouton du bas ou leur entrée du menu ⋮ disparaît.
  - Un formulaire servi sans enregistrement s'ouvre aussi en panneau, et `opens_in: page` en vraie page
    (`useItemActions`).
- **Portée** : web (`Listing`, `ListingResource`, `MyPackListing`, `OfferPackListing`, `MyPartnerListing`, `OfferListing`), app (`BarAction`, `ProfileListScreen`,
  `ProfileSubMenuScreen`, `useItemActions`, types).
- **Tranché par** : humain
