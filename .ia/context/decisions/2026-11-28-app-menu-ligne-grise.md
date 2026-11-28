# `2026-11-28` — App : la ligne grise sous chaque lien du menu du profil

- **Type** : décision
- **Question posée** : contrat `specs/2026-11-28-panneau-et-profil.md`, API point 4, partie app.
- **Ce qui est retenu** :
  - `ProfileMenuItem.description?: string | null` ; `ProfileMenuLink` la rend sous le libellé
    (`type="small"`, `themeColor="textSecondary"`, `profile-link-<key>-description`), via `ProfileMenuLinks` : menu
    principal et sous-menus.
- **Décidé seul (mode nuit)** : une description vide (`''`) n'affiche rien, comme `null`.
- **Portée** : app (`features/auth`).
- **Tranché par** : session de nuit
