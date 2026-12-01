# `2026-12-01` — Le logo et le pays seulement sur l'Accueil et la Recherche

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « est-ce une bonne idée d'avoir le logo et le
  sélecteur de pays dans la barre du haut de toutes les pages ? » ; recommandation (le logo sert à l'arrivée, le pays
  ne compte que là où il change les offres affichées ; ailleurs, le titre de la page) ; réponse : « oui, fais-le ».
- **Ce qui est retenu** : la barre du haut des onglets (`AppTopBar`) garde le mot « stay » et le drapeau sur
  l'Accueil et la Recherche ; sur « Mon espace », Notifications et Profil, elle affiche le titre de l'onglet (servi
  par les textes de l'API, `tabs.*`), à gauche, sans logo ni pays. Les sous-pages gardent leur en-tête à flèche.
  Le pays n'est pas un réglage du compte : il sert seulement à naviguer d'un pays à l'autre pour en voir les offres
  (précision de l'humain, le 2026-12-01) ; il reste donc là où l'on parcourt les offres, et ne va pas dans
  « Préférences ».
- **Complété le même jour** : la page Notifications ne répète plus son titre dans son contenu (il est dans la barre
  du haut), et sa recherche remonte sous la barre (espace de 8 au lieu de 24).
- **Motif** : la demande ; la barre est dessinée par l'app (la servir page par page serait plus lourd pour un réglage
  qui bouge rarement) : accord donné après présentation.
- **Portée** : app (`AppTopBar` `title`, `app/(tabs)/_layout.tsx`, `AppTopBar.test`).
- **Tranché par** : l'humain (accord dans le chat)
