# `2026-12-02` — Cartes de « Mes offres » : l'adresse sous le titre, les vues à côté des étoiles

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « dans les cards mes offres, ajouter l'adresse en
  dessous du titre et déplacer le nombre de vues à coté du nombre d'étoiles des reviews ».
- **Ce qui est retenu** :
  - `OfferListing` sert l'adresse complète de l'offre (`Offer::fullAddress()`, comme la fiche) en ligne de détail,
    juste sous le titre saisi (la ligne grise sous la ligne du type) ; l'adresse et son pays sont chargés avec la liste.
  - Les vues peuvent se placer à droite des étoiles : `ListItem::views(..., besideRating: true)`, servi
    `views.beside_rating`. L'app (`ListItemCard`) les pose alors sur la ligne des étoiles, à côté de l'œil « Voir »
    s'il y en a un, sinon sur leur propre ligne comme avant. Sans note, les vues restent seules à droite sur cette
    ligne.
- **Motif** : la demande ; « sous le titre » lu comme sous le titre saisi (décidé seul, la ligne grise existante).
- **Portée** : web (`ListItem`, `OfferListing`, `OfferCountersApiTest`) ; app (`ListItemCard`, `ViewsCount`, test).
- **Tranché par** : l'humain (demande dans le chat) ; la place exacte de l'adresse : décidé seul.
