# `2026-12-01` — Le cœur reçoit son retrait servi, plus de point d'API

- **Type** : décision
- **Complète** : 2026-12-01-panneau-favoris-servi.md
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « ok du coup endpoint sert à quoi ? » ; constat : il ne
  servait plus qu'au retrait (et à un ajout sans liste qui n'arrive plus), l'app en déduisant la méthode et vérifiant sa
  forme. Proposition : servir le retrait comme un envoi. Réponse : « oui, fais-le ».
- **Ce qui est retenu** :
  - `favorite` d'une carte et de la fiche : `active`, `remove` (l'envoi du cœur plein : `DELETE
    /v1/offers/{offer}/favorite`, suite `stay`, sans message), `list` et `filter` (le panneau du cœur vide). Plus
    d'`endpoint`.
  - Serveur : `ListItem::favorite(bool $active, Submission $remove, string $list, array $filter)` ;
    `Offer::favoriteEndpoint()` remplacée par `Offer::favoriteRemoval()`.
  - App : le cœur plein exécute l'envoi servi (`profileSubmission`, `submitAndFollow`), un envoi inconnu n'est pas
    envoyé ; plus d'ajout direct sans liste ; `ListService.setFavorite` et sa garde d'adresse retirés. Un message vide
    n'affiche pas de bandeau (`showToast`).
- **Motif** : règle `serveur-d-abord` : l'app ne connaît plus ni la méthode ni l'adresse du cœur.
- **Portée** : web (`packages/form` `ListItem`, `ListingResource` ; module Offer : `Offer`, `OfferBrowseListing`,
  `WishlistOffersListing`, `BookingListing`, `OfferDetailResource`) ; app (`FavoriteHeart`, `ListService`, types,
  `Toast`).
- **Corollaires** : `PUT /v1/offers/{offer}/favorite` sans nom (sa première liste) reste dans l'API, sans client dans
  l'app.
- **Tranché par** : l'humain (accord dans le chat)
