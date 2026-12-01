# `2026-12-01` — Textes, e-mails et page d'accueil passent à « Stay »

- **Type** : décision
- **Question posée** : remplacer les « yamo » encore visibles des membres et passer la page `/` au logo Stay (suite de
  `2026-12-01-app-renommee-stay.md`, qui laissait ces points hors de sa portée).
- **Réponse** :
  - Fichiers de langue du module Auth (fr, en, de : `verification`, `email`, `phone`, `privacy`, `identity`, `form`) :
    le nom s'écrit `:app`, rempli par `config('app.name')` à chaque appel (e-mails, SMS, vues des e-mails, formulaires,
    menu du profil). Changer `APP_NAME` suffit désormais à renommer ces textes.
  - Conditions d'utilisation et politique de confidentialité (`resources/legal/*/`) : « Stay » écrit en dur, comme le
    reste d'un texte juridique ; la version (`legal.version`) n'est pas relevée, le fond ne change pas.
  - Fichier joint de « Mes données » : `Str::slug(config('app.name')).'-donnees.json'` (`stay-donnees.json`).
  - Page `/` : `stay-mot-couleur.svg`, et `stay-mot-inverse.svg` en thème sombre (165 × 69, pas de version verticale).
  - Documentation de l'API (`config/scramble.php`) : « Stay API ».
  - Commentaires de `App\Support\Brand` et du panneau d'administration : le violet est celui du logo Stay ; `ACCENT`,
    `DEEP` et `ACCENT_ON_DARK` sont conservés (l'app mobile garde le rose en accent dans `theme.ts`), notés « ancien
    logo » et inutilisés côté serveur.
- **Motif** : le nom affiché vient du serveur (`.ia/rules/serveur-d-abord.md`) ; `config('app.name')` évite d'écrire le
  nom une seconde fois là où la phrase le permet.
- **Portée** : ne couvre pas les clés de stockage internes de l'app mobile (préfixe `yamo`), le projet ddev (`yamo`),
  le district « Yamoussoukro », ni les fichiers `yamo-*` de `public/images/logo/`, que plus rien n'affiche (leur retrait
  est proposé à l'humain), ni le retrait du rose d'accent de la marque.
- **Tranché par** : la session, sur la demande de la session de renommage, le 2026-12-01.
