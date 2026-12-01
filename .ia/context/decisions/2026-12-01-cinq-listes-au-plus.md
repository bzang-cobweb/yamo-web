Remplacée par : 2026-12-01-dix-listes-au-plus.md (la limite passe à 10)

# `2026-12-01` — Cinq listes de favoris au plus

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « limiter le nombre de liste à créer à 5 ».
- **Ce qui est retenu** :
  - Un membre a au plus cinq listes nommées (`Wishlist::MAX_PER_USER`, `WishlistService::canCreateList()`) ;
    « Récemment consultés » ne compte pas.
  - À cinq, « Enregistrer dans une liste » n'a plus de bouton « Créer une liste » (`footerFor` rend `null`) ; ranger
    dans une liste existante reste possible.
  - Une sixième demandée quand même (`PUT /v1/offers/{offer}/favorite` avec `name`) est refusée sur `name` : « Vous
    avez déjà 5 listes : rangez l'offre dans l'une d'elles. » (fr, en, de).
  - Un membre qui aurait déjà plus de cinq listes les garde ; il ne peut plus en créer.
- **Motif** : la demande ; servie par le serveur, rien dans l'app (règle `serveur-d-abord`).
- **Portée** : web (`Wishlist`, `WishlistService`, `OfferFavoriteRequest`, `WishlistPickerListing`, textes,
  `WishlistApiTest`).
- **Tranché par** : l'humain (demande dans le chat) ; le bouton masqué et le texte du refus : décidés seul.
