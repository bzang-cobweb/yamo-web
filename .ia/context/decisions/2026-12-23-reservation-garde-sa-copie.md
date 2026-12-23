# `2026-12-23` — La réservation lit sa copie de l'annonce, jamais l'annonce

- **Type** : conséquence de conception
- **Question posée** : comment le code lit-il une annonce depuis une réservation (contrat
  `specs/2026-12-23-supprimer-ou-archiver-une-annonce.md`) ?
- **Décision** : par `Booking::listing()`, `host_id`/`host`, `country_id` et `address`. `Booking::offer` peut être `null` : il ne sert
  qu'à la photo, au téléphone, aux instructions d'arrivée, à l'indication et à la date de disponibilité.
- **Motif** : une annonce effacée laisse `offer_id` à `null` ; l'historique, le reçu, les droits et les avis ne doivent pas en dépendre.
- **Portée** : tout code qui part d'une réservation. La copie suit l'annonce tant que la réservation est ouverte
  (`Booking::followOffer()`), sauf les montants.
- **Corollaires** : un nouvel attribut de l'annonce montré sur une réservation passe par la copie (`details`) ; la règle de retrait
  vit dans `BookingService::withdraw()`, appelée par `Offer::delete()` et `OfferService`.
- **Tranché par** : session de nuit, en application du contrat validé.
