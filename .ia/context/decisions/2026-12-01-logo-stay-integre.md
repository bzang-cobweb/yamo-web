# `2026-12-01` — Logo Stay intégré dans l'app : deux déclinaisons, icône et démarrage violets

- **Type** : décision
- **Modifie** (déclinaisons du logo dans l'app) : `2026-11-17-logo-livre-avec-le-code.md`.
- **Question posée** : demande de l'humain dans le chat, le 2026-12-01 : « intègre le logo dans l'app » (logo retenu :
  `2026-12-01-logo-stay-toit.md`).
- **Réponse** :
  - `BrandLogo` n'a plus que deux déclinaisons : `word` (le mot « stay », le s à toit, la queue du y sous le nom ;
    165 × 69) et `symbol` (le s à toit seul ; 39 × 51.5). La déclinaison `vertical` est retirée : le mot porte
    déjà le symbole, un symbole au-dessus du mot répéterait le « s ».
  - Barre du haut : le mot à 28 de haut (24 avant), les lettres gardent la taille de l'ancien mot.
  - Écran d'entrée : le mot à 72 de haut, à la place du logo vertical à 160.
  - Connexion et écran hors ligne : le symbole, aux mêmes tailles qu'avant.
  - `BRAND_NAME` (lu par les lecteurs d'écran) : « Stay ».
  - Icône d'app, icônes Android (fond, avant-plan, monochrome), favicon : le s à toit blanc sur violet `#7B5CFA`.
    Écran de démarrage : le mot blanc sur violet `#7B5CFA` (`app.json`, au lieu de `#241452`).
  - Sources dans `web/public/images/logo/stay-*` (mot et symbole en couleur, inverse et blanc, icône SVG et PNG
    1024) ; l'app garde la copie de `stay-mot-*` et `stay-symbole-*` (couleur, inverse) ; ses fichiers `yamo-*`
    sont retirés.
- **Motif** : la demande ; le logo retenu ; la décision du 2026-11-17 (logo livré avec le code, une copie dans l'app).
- **Portée** : l'app mobile et les sources du logo. Ne couvre pas : le nom de l'app dans `app.json` (`name`, `slug`,
  `scheme`, texte de la permission photos, encore « YaMo » / « yamo »), la page `/` du web
  (`home.blade.php` affiche encore `yamo-logo-vertical-*`) ni les fichiers `yamo-*` du web, les textes et e-mails qui
  disent « yamo ».
- **Corollaires** :
  - L'icône, les icônes Android et l'écran de démarrage ne changent sur un téléphone qu'avec une nouvelle version
    native de l'app (pas une mise à jour JavaScript).
  - Les PNG sont rendus depuis les SVG (Chrome sans interface) ; pour les refaire, repartir des sources.
- **Tranché par** : humain (la demande) ; les déclinaisons, tailles et couleurs de démarrage, par la session.
