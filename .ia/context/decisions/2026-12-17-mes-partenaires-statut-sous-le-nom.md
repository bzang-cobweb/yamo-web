# `2026-12-17` — « Mes partenaires » : le statut sous le nom

- **Type** : décision
- **Question posée** : « remettre la pastille cards partenaire en haut à droite et changer la position entre le nom du
  partenaire et le statut » (humain, chat du 2026-12-17).
- **Décision** : sur la carte de « Mes partenaires », à côté du logo : le nom, puis le statut, puis vues et clics. La
  pastille des messages non lus reste en haut à droite de la carte (l'essai « en bas à droite » n'est pas gardé).
- **Remplace** : « la pastille avant le nom » (décision 2026-12-16-mes-partenaires-pastille-avant-le-nom).
- **Mécanisme** : `MyPartnerListing`, `ListItem::tagBottom()` (`tag.position: bottom`, déjà rendu par l'app).
- **Portée** : serveur seulement ; test `MyPartnerApiTest`.
- **Tranché par** : humain.
