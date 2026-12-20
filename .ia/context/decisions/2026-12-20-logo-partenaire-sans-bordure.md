# `2026-12-20` — Page d'un partenaire : son logo sans bordure quand il est renseigné

- **Remplace** (en partie) : `2026-12-14-page-partenaire-logo-carre.md` — le carré était bordé dans tous les cas.
- **Type** : décision
- **Question posée** : « page partenaire enlever bordure sur le logo quand il est renseigné » (humain, chat du 2026-12-20).
- **Décision** : dans l'en-tête de la page d'un partenaire, le logo carré aux coins arrondis n'a plus de bordure quand il
  existe ; sans logo, sa place vide garde sa bordure et l'icône d'image manquante.
- **Portée** : app seulement (`ProfileSubMenuScreen`, l'en-tête `image_shape: 'square'`), accordé par la demande ; tests
  `ProfileSubMenuScreen.test.tsx`.
- **Tranché par** : humain.
