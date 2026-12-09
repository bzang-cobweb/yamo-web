# `2026-12-09` — Page d'un partenaire : « Historique » en panneau, comme « Statistiques »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « Mes partenaires -> partenaire détail -> statistiques
  ouvrir dans un panel », puis « pareil pour historique » (« in panel like abonnement »).
- **Ce qui est retenu** : le lien « Historique » de la page d'un partenaire est servi `opens_in: 'sheet'` ; l'app
  ouvre le sous-menu `partner.{id}.history` dans un panneau, à sa hauteur maximale, comme « Statistiques ».
- **Constat** : « Statistiques » était déjà servi en panneau (décision 2026-12-07-statistiques-en-panneau) ; rien à
  changer pour lui. « Modifié par » est sans lien (décision 2026-12-05-historique-modifie-par-sans-lien) : rien ne
  s'ouvre depuis le panneau.
- **Portée** : web (`PartnerSpaceMenu`, test de l'API). Rien côté app : la capacité existe.
- **Vérifié** : `ddev artisan test --compact Modules/Partner/tests/Feature/Api` ; sur MariaDB, `history` et
  `statistics` servis `opens_in=sheet`.
- **Tranché par** : l'humain
