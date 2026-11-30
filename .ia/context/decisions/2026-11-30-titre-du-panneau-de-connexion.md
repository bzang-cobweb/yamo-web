# `2026-11-30` — Le panneau de connexion a pour titre « Se connecter ou s'inscrire »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « ajouter titre se connecter ou s'inscrire à la page de
  login ».
- **Ce qui est retenu** : `LoginForm` sert un `navigation_title` égal à son titre. La barre du panneau affiche
  « Se connecter ou s'inscrire », comme les étapes suivantes affichent « Se connecter » ou « S'inscrire ». Le titre du
  contenu, sous le logo, reste.
- **Motif** : la demande. Chaque étape du panneau a désormais un titre dans sa barre.
- **Portée** : web (`Modules/Auth/app/Forms/LoginForm.php`). L'app ne change pas : elle affiche déjà le
  `navigation_title` servi.
- **Corollaires** : remplace, pour la connexion seulement, la barre sans titre de la décision 2026-11-28-panneau-et-profil.
- **Tranché par** : l'humain (demande dans le chat)
