Remplace en partie : 2026-11-27-listes-de-favoris.md (les cartes de « Mes favoris », photo en petit à gauche)

# `2026-12-01` — « Mes favoris » : des cartes comme celles de l'accueil

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « faire les cards de la liste comme ceux la page
  d'accueil », précisé par son choix : « Mes favoris ».
- **Ce qui est retenu** : `WishlistListing` (`offer.wishlists`) sert ses cartes sans `imageSide()` (la photo en haut,
  remplissant la carte) et deux par ligne (`columnsFor` : 2), comme « À la une ». Rien dans l'app.
- **Constaté au simulateur** : une liste sans offre n'a pas de photo, sa carte est plus courte ; deux cartes d'une
  même ligne n'ont pas la même hauteur (titre sur deux lignes). L'accueil réserve la place de la photo et aligne les
  hauteurs ; l'app ne le fait pas pour une liste servie : question posée à l'humain.
- **Motif** : la demande.
- **Portée** : web (`WishlistListing`, `WishlistApiTest`).
- **Tranché par** : l'humain (demande et choix dans le chat)
