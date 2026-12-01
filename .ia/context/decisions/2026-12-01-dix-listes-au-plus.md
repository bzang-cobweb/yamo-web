Remplacée par : 2026-12-01-limite-listes-reglage.md (la limite se règle dans le back-office)

Remplace : 2026-12-01-cinq-listes-au-plus.md (la limite seulement)

# `2026-12-01` — Dix listes de favoris au plus

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « mettre la limite a 10 listes ».
- **Ce qui est retenu** : `Wishlist::MAX_PER_USER` passe de 5 à 10. Le reste de 2026-12-01-cinq-listes-au-plus tient :
  « Récemment consultés » ne compte pas, plus de bouton « Créer une liste » au maximum, une liste de plus refusée sur
  `name` (« Vous avez déjà 10 listes : rangez l'offre dans l'une d'elles. »).
- **Motif** : la demande.
- **Portée** : web (`Wishlist`, `WishlistApiTest`, commentaires).
- **Tranché par** : l'humain (demande dans le chat)
