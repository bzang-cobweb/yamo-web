# `2026-11-28` — App : le logo au-dessus du formulaire de connexion, sans mémoire de l'appareil

- **Type** : décision
- **Question posée** : demande de l'humain dans le chat, le 2026-11-28 : « ajouter le logo dans la page de connexion
  quand il n'y a pas de cookie ».
- **Ce qui est retenu** : dans le panneau « Se connecter ou s'inscrire » (`AuthFlow`), le formulaire `auth.login` est
  précédé du logo YaMo (`BrandLogo`, déclinaison `symbol` — les deux cercles —, 56 de haut, centré, 24 au-dessus du titre en plus de l'écart, `testID="auth-logo"`) quand
  l'appareil n'a pas de mémoire du dernier moyen de connexion (« cookie », décision 2026-11-28-connexion-panneau).
  Après « Ce n'est pas vous ? », la mémoire est effacée : le logo apparaît.
  Puis, demande du 2026-11-28 (« mettre le logo la page de connexion cookie ») : « Bon retour » (avec la mémoire)
  porte le même logo au-dessus.
- **Motif** : la demande ; le « cookie » est la mémoire de l'appareil (`utils/last-sign-in.ts`).
- **Portée** : app (`features/auth/components/AuthFlow.tsx`, `withLogo`). Sans logo : le formulaire atteint avec une
  mémoire (« Essayer autrement » vers un identifiant inconnu).
- **Corollaires** : la variante et la taille sont des constantes de `AuthFlow` (`LOGO_HEIGHT`).
- **Tranché par** : l'humain (demande dans le chat) ; la déclinaison et la taille, par la session.
