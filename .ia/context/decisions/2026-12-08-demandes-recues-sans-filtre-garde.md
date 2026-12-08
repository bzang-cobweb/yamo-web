# `2026-12-08` — « Demandes reçues » de « Mon espace » s'ouvre sans l'offre gardée par l'app

Complète : 2026-12-08-mon-espace-demandes-recues.md

- **Type** : décision (correctif)
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « pourquoi demandes reçues annonce 11 réservations en
  attente et quand je clique j'ai juste 3 ».
- **Constat** : 11 est juste (20 demandes reçues, 11 en attente, sur trois offres). L'app garde en mémoire les filtres
  d'une liste par son nom ; « Réservations » de la page d'une offre ouvre la même liste (`offer.bookings.received`) avec
  cette offre choisie, et « Demandes reçues » l'ouvrait ensuite avec cette offre encore choisie.
- **Ce qui est retenu** : un lien de « Mon espace » peut servir `filter` (`ProfileMenuLinks::addList(filter:)`), les
  filtres posés à l'ouverture à la place de ceux gardés, comme les liens des sous-menus ; « Demandes reçues » sert
  `{offer: ''}` : l'app efface les filtres gardés (une valeur vide ne filtre pas) et montre toutes ses demandes.
- **Motif** : le défaut constaté ; serveur seul, l'app sait déjà poser les filtres d'un lien.
- **Portée** : web (`ProfileMenuLinks`, `OfferServiceProvider`). Rien dans l'app.
- **Tranché par** : Claude, correctif d'un défaut signalé par l'humain
