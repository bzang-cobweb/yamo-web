# `2026-12-12` — Carte passée avec « Laisser votre avis » : sans la pastille « Terminée »

- **Type** : décision
- **Question posée** : « pour la période passées ne pas afficher la pastille terminée si on affiche déjà le bouton
  laisser votre avis » (humain, chat du 2026-12-12).
- **Décision** : sur la carte de l'hôte (« Réservations reçues », « Réservations » de la page d'une offre), quand le
  bouton « Laisser votre avis » est servi, la pastille du statut n'est pas servie. Sans bouton (avis déjà donné, ou
  l'avis du voyageur pas encore donné), « Terminée » reste.
- **Motif** : la demande ; le bouton dit déjà que le séjour est terminé.
- **Portée** : `OfferRequestItem::make(withStatus:)`, `ReceivedBookingListing::item` ; serveur seulement. La carte du
  voyageur garde son statut sur la photo.
- **Tranché par** : humain.
