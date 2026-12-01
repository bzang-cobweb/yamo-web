Remplacée en partie par : 2026-12-01-reservations-sans-recherche.md (« Mes réservations » perd aussi son bouton)

# `2026-11-30` — Les favoris n'ont plus le bouton « Rechercher un logement »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-30 : « dans la liste d'un favoris enlever le bouton
  rechercher un logement du footer », puis « l'enlever aussi de la liste des favoris ».
- **Ce qui est retenu** : ni « Mes favoris » (`WishlistListing`, `offer.wishlists`, la liste des listes) ni une liste
  de favoris ouverte (`WishlistOffersListing`, `offer.wishlist`) ne servent de bouton en bas (`footer` nul). « Mes
  réservations » garde le sien.
- **Motif** : la demande.
- **Portée** : web (`Modules/Offer/app/Lists/WishlistListing.php`, `WishlistOffersListing.php`). L'app n'affiche pas de bouton sans `footer`.
- **Corollaires** : aucun autre.
- **Tranché par** : l'humain (demande dans le chat)
