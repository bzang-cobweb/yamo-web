# `2026-12-14` — Page d'un partenaire : le logo dans un carré

- **Type** : décision
- **Question posée** : « page partenaire logo carré » (humain, chat du 2026-12-14).
- **Décision** : en tête de la page d'un partenaire (`PartnerSpaceMenu`), le logo s'affiche entier dans un carré aux
  coins arrondis, bordé, comme dans le panneau d'une invitation reçue ; sans logo, le même carré avec l'icône d'image.
- **Mécanisme** : `header.image_shape = 'square'`, nouvelle forme de l'en-tête des sous-menus de l'app (96 × 96, coins
  de 12). Changement d'app : demande explicite de l'humain.
- **Portée** : serveur — `PartnerSpaceMenu`, test. App — `ProfileSubMenuScreen`, type `ProfileSubMenuHeader`, test.
- **Tranché par** : humain.
