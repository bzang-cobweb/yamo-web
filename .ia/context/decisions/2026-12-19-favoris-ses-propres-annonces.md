# `2026-12-19` — On peut mettre ses propres annonces en favoris

- **Type** : décision
- **Question posée** : « on peut mettre en favoris ses propres annonces » (2026-12-15, lu ce jour-là comme une question,
  sans changement), puis « On ne met jamais en favoris ses propres annonces j'ai supprimé cette règle l'autre jour » et
  « Oui, l'autoriser » (humain, chat du 2026-12-19).
- **Décision** : le cœur est servi sur ses propres annonces comme sur les autres (accueil, recherche, carrousels, fiche,
  « Avis à donner », « Vos avis ») ; l'API accepte de les mettre en favoris et de les retirer ; le panneau des listes
  et « Nouvelle liste » s'ouvrent aussi pour elles. Les autres règles restent : une annonce non affichée aux autres ne
  s'ajoute pas (404), elle se retire. « Récemment consultés » n'enregistre toujours pas ses propres annonces.
- **Motif** : la demande.
- **Portée** : serveur seulement — `OfferPolicy::favorite` et `unfavorite`, `OfferBrowseListing`, `MyReviewsListing`,
  tests `OfferFavoriteApiTest`, `WishlistApiTest`. Le texte `offer.favorites.own_offer` n'est plus utilisé.
- **Tranché par** : humain.
