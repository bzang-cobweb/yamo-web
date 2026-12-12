Remplacée (en partie) par : 2026-12-12-pastille-echeance-hote-voyageur.md

# `2026-12-02` — « Mes réservations » : l'échéance d'une réservation acceptée ; « Laisser un avis » sur la carte

- **Type** : décision
- **Complète** : 2026-12-02-reservations-carte-recentree.md
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « est-ce qu'il y'a une autre information ou lien à
  mettre dans le card d'une réservation » ; propositions : l'échéance, « Laisser un avis » ; réponse : « Les deux ».
- **Ce qui est retenu** :
  - Après les dates en gras, pour une réservation acceptée pas encore terminée : « Aujourd'hui », « Demain »,
    « Dans 5 jours », « En cours » (`BookingItem::when`, textes `offer::booking.list.when_*`, fr/en/de). Rien pour les
    autres statuts.
  - Terminée, tant que le membre n'a pas donné son avis sur l'offre : un bouton « Laisser un avis » sur la carte, vers
    le formulaire d'avis de l'offre (`/offers/{id}/review`), comme sur la page de la demande. Un bouton plutôt qu'une
    pastille : les pastilles du bas de carte ne se touchent pas.
- **Motif** : voir ce qui arrive bientôt ; faire vivre les avis.
- **Portée** : web (`BookingItem`, `BookingListing`, textes, `BookingApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (choix dans le chat) ; le bouton plutôt que la pastille, les libellés : décidé seul.
