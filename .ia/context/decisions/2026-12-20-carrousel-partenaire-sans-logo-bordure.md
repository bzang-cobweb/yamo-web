# `2026-12-20` — Carrousel de partenaires de l'accueil : une bordure autour d'un partenaire sans logo

- **Type** : décision
- **Question posée** : « partenaires carousel mettre bordure si pas de logo » (humain, chat du 2026-12-20).
- **Décision** : dans le carrousel de partenaires de l'accueil, un partenaire sans logo (son nom au centre) a une bordure,
  aux coins arrondis, de la couleur des autres bordures ; avec un logo, aucune bordure, comme avant. La page
  « Partenaires » ne change pas.
- **Portée** : app seulement (`PartnerLogo`, option `outlinedWhenEmpty`, passée par `PartnersStrip`), accordé par la
  demande ; test `PartnersStrip.test.tsx`.
- **Tranché par** : humain.
