# `2026-12-01` — Le s à toit seul là où étaient les deux cercles de YaMo

- **Type** : décision
- **Modifie** (écran de démarrage seulement) : `2026-12-01-logo-stay-integre.md`.
- **Question posée** : demande de l'humain, transmise par la session principale le 2026-12-01 : « Utiliser le logo S
  tout seul là où il y avait le logo 2 cercles de yamo ».
- **Réponse** : le symbole de Stay, le s minuscule coiffé d'un toit, remplace les deux cercles partout où ils
  s'affichaient :
  - app mobile, écran de démarrage (`assets/images/splash-icon.png`) : le s à toit blanc sur violet `#7B5CFA` (et non
    plus le mot) ;
  - web : `public/favicon.svg` (s à toit violet, fond transparent), `public/favicon.ico` (32 et 48),
    `public/apple-touch-icon.png` (180, s blanc sur violet, comme l'icône d'app).
  Déjà en place : la déclinaison `symbol` de `BrandLogo` (connexion, écran hors ligne), l'icône d'app, les icônes
  Android et le favicon de l'app.
- **Motif** : la demande ; à ces tailles et sur ces fonds, le mot entier ne tient pas, le monogramme si.
- **Portée** : ne couvre pas le back-office, qui n'affichait aucun logo (le nom en texte) ; ni les fichiers `yamo-*`
  de `public/images/logo/`, que plus rien n'affiche.
- **Corollaires** : l'écran de démarrage ne change sur un téléphone qu'avec une nouvelle version native de l'app.
- **Tranché par** : humain (la demande) ; les fonds et tailles, par la session.
