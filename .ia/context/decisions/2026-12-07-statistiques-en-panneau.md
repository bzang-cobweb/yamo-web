# `2026-12-07` — « Statistiques » d'une offre ou d'un partenaire, dans un panneau

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « ouvre statistiques dans un panel ». Le changement de
  l'app a été présenté, puis accepté : « Oui, modifie l'app ».
- **Ce qui est retenu** :
  - **Serveur.** Sur la page d'une offre et sur celle d'un partenaire, le lien « Statistiques » (sous-menus
    `offer.{id}.stats` et `partner.{id}.stats`) sert `opens_in: 'sheet'`.
  - **App.** Un lien de sous-menu marqué `opens_in: 'sheet'` ouvre ce sous-menu dans un panneau (`BottomSheet`), à la
    hauteur de son contenu, par-dessus la page :
    - son titre dans la barre ;
    - ses lignes dessous ;
    - la croix ou le glissement vers le bas le ferme ;
    - code : `ProfileMenuLink` (`onOpen`), `ProfileMenuLinks` (`onOpenSheet`), `ProfileSubMenuScreen`
      (`SubMenuSheet`).
  - **Les autres liens** s'ouvrent comme avant.
- **Motif** : la demande.
- **Portée** : web (`OfferSpaceMenu`, `PartnerSpaceMenu`, `OfferSpaceApiTest`, `PartnerSpaceApiTest`) ; app (types,
  `ProfileMenuLink`, `ProfileMenuLinks`, `ProfileSubMenuScreen`, son test).
- **Tranché par** : l'humain
