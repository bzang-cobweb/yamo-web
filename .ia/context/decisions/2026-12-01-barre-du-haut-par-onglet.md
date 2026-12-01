# `2026-12-01` — Le logo et le pays seulement sur l'Accueil et la Recherche

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « est-ce une bonne idée d'avoir le logo et le
  sélecteur de pays dans la barre du haut de toutes les pages ? » ; recommandation (le logo sert à l'arrivée, le pays
  ne compte que là où il change les offres affichées ; ailleurs, le titre de la page) ; réponse : « oui, fais-le ».
- **Ce qui est retenu** : la barre du haut des onglets (`AppTopBar`) garde le mot « stay » et le drapeau sur
  l'Accueil et la Recherche ; sur « Mon espace », Notifications et Profil, elle affiche le titre de l'onglet (servi
  par les textes de l'API, `tabs.*`), à gauche, sans logo ni pays. Les sous-pages gardent leur en-tête à flèche.
  Changer de pays depuis « Préférences » n'est pas fait (le pays reste accessible depuis l'Accueil et la Recherche).
- **Motif** : la demande ; la barre est dessinée par l'app (la servir page par page serait plus lourd pour un réglage
  qui bouge rarement) : accord donné après présentation.
- **Portée** : app (`AppTopBar` `title`, `app/(tabs)/_layout.tsx`, `AppTopBar.test`).
- **Tranché par** : l'humain (accord dans le chat)
