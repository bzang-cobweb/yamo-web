# `2026-12-01` — Le logo de l'app est lu sous le nom servi par l'API

- **Type** : décision
- **Modifie** (`BRAND_NAME` seulement) : `2026-12-01-logo-stay-integre.md`.
- **Question posée** : demande de l'humain dans le chat, le 2026-12-01 : « fais lire le nom servi par l'API au logo
  de l'app ».
- **Réponse** : `BrandLogo` (app mobile) n'a plus de nom écrit dans le code (`BRAND_NAME` retiré). Les lecteurs
  d'écran lisent le nom servi par `GET /api/v1/app` (`APP_NAME` du serveur, via `useApplication`) ; tant qu'il n'est
  pas connu (chargement, hors ligne), le nom de l'app installée (`app.json`, `Constants.expoConfig.name`).
- **Motif** : la demande ; `2026-12-01-nom-jamais-en-dur.md` ; `.ia/rules/serveur-d-abord.md`.
- **Portée** : le nom lu sur le logo. Ne couvre pas le dessin du logo (fichiers livrés avec l'app,
  `2026-11-17-logo-livre-avec-le-code.md`) ni le nom sous l'icône (`app.json`, natif).
- **Corollaires** : `BrandLogo` dépend de `useApplication` (et donc d'un `QueryClientProvider`, présent à la racine de
  l'app) ; les tests qui l'affichent simulent `useApplication`.
- **Tranché par** : humain (la demande) ; le nom de repli, par la session.
