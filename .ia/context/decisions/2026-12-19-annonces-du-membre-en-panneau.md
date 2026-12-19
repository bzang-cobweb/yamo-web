# `2026-12-19` — Les annonces d'un membre s'ouvrent dans un panneau

- **Type** : décision
- **Question posée** : « annonces du membre affichées dans un panel ».
- **Ce qui est retenu** : la flèche du carrousel « Annonces » de la page d'un membre ouvre la liste entière
  (`offer.member`, filtrée sur lui) dans un panneau : le carrousel sert `list`, `filter` et `opens_in: sheet`
  (`link` reste pour une app plus ancienne) ; l'app l'ouvre avec `ListSheet` (changement de l'app, générique au
  carrousel).
- Puis « annonces membre faire les petites cards 2 par ligne. la flèche vers cette liste s'affiche si seulement plus de
  2 annonces du membre » : la liste entière sert deux petites cartes par ligne (`columnsFor`, comme « Récemment
  consultés ») ; la flèche, sa liste et son panneau ne sont servis qu'au-delà de deux annonces.
- **Portée** : web (`MemberOffersListing::carousel`), app (`OfferCarousel`, `MemberScreen`, types).
- **Tranché par** : humain
