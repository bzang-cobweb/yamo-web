# `2026-12-14` — « Mes partenaires » : le statut après le nom

- **Type** : décision
- **Question posée** : « déplacé statut partenaire après le titre dans cards mes partenaires » (humain, chat du 2026-12-14).
- **Décision** : sur la carte de « Mes partenaires », la pastille de validation (`tag`) passe de sa ligne au-dessus du
  logo à la ligne après le nom (`tagBottom()` ; plus de slogan entre les deux, décision
  2026-12-14-mes-partenaires-sans-slogan) ; la pastille d'affichage (`second_tag`) la suit sur la même ligne.
- **Mécanisme** : app, `ListItemCard` — un `tag` en position `bottom` emmène `second_tag` sur sa ligne (retour à la
  ligne s'il le faut). Changement d'app : demande explicite de l'humain.
- **Portée** : serveur — `MyPartnerListing`, test. App — `ListItemCard`, test.
- **Tranché par** : humain.
- **Remplacée par** : la pastille avant le nom (décision 2026-12-16-mes-partenaires-pastille-avant-le-nom).
