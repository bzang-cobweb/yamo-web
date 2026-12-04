# `2026-12-04` — « Mon espace » : la note avec une seule étoile

- **Type** : décision
- **Complète** : 2026-12-02-mes-offres-avis-favoris.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « le tag reviews sur les cards dans mon espace ne mettre
  que l'icône étoile » ; proposition : une option servie `single_star`, l'app dessine une étoile au lieu de cinq ;
  réponse : « Oui, fais-le ».
- **Ce qui est retenu** : sur les cartes de « Mes offres », la pastille de la note montre une seule étoile (gris, comme
  l'œil, le cœur et la main des autres pastilles), puis « 4,7 (3) » ; toucher ouvre toujours les avis ; l'accessibilité
  lit toujours la note entière. Ailleurs (accueil, recherche), les cinq étoiles.
- **Motif** : la demande.
- **Portée** : web : `ListItem::rating(..., singleStar)` (clé `single_star`), `OfferListing` ; test `OfferReviewApiTest`.
  Mobile : type `rating.single_star`, `ItemReviews` (icône `star.fill`), test `ProfileListScreen`. Fixé côté app avec
  l'accord de l'humain (règle `serveur-d-abord`) ; redéploiement de l'app nécessaire (sans lui, les cinq étoiles).
- **Tranché par** : l'humain (accord dans le chat).
