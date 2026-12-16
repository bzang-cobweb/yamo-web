# `2026-12-16` — « Mes partenaires » : la pastille et le nom inversés

- **Type** : décision
- **Question posée** : « mes partenaires cards inversé la pastille et le nom », puis « j'ai demandé d'inverser pas de
  mettre dans une autre position » (humain, chat du 2026-12-16).
- **Décision** : sur la carte de « Mes partenaires », dans la colonne du texte à côté du logo, la pastille passe avant
  le nom : pastille, nom, puis vues et clics (avant : nom, pastille, vues et clics). La seconde pastille, s'il y en a
  une, la suit sur sa ligne.
- **Remplace** : « le statut après le nom » (décision 2026-12-14-mes-partenaires-statut-sous-le-nom).
- **Mécanisme** : serveur — `ListItem::tagAbove()` (paquet form, `tag.position: above`), `MyPartnerListing`. App —
  `ListItemCard` : à côté d'une image, une pastille `above` juste au-dessus du titre. Changement d'app accepté
  (« Au-dessus du nom (app) »).
- **Portée** : serveur et app ; tests `MyPartnerApiTest`, app `ProfileListScreen`. Nouvelle version de l'app nécessaire.
- **Tranché par** : humain.
