# `2026-12-19` — Page de profil d'un membre sans titre, donc sans bordure

- **Type** : décision
- **Question posée** : « page de profil enlever le titre et donc la bordure ».
- **Ce qui est retenu** : la page d'un membre (`MemberProfile::show` et `minimal`) sert un titre vide ; l'app ne dessine
  plus la bordure d'une barre sans titre ni sous-titre (`BackHeader`), comme le panneau d'un membre (décision
  2026-12-14-profil-panneau-sans-titre). La flèche de retour reste.
- **Portée** : web (`MemberProfile`), app (`BackHeader`, générique : toute barre sans titre).
- **Tranché par** : humain
