# « x réservations en attente » au lieu de « x demandes en attente »

- **Date** : 2026-12-06
- **Type** : décision
- **Tranché par** : l'humain, dans le chat (« mes offres cards renommer x demandes en attente par x réservations en attente »)

## Décision
Le compteur des cartes de « Mes offres » dit « 1 réservation en attente » / « x réservations en attente »
(en : pending booking(s), de : ausstehende Buchung(en)).

## Motif
Même vocabulaire que le filtre « Réservation » (2026-12-06-mes-offres-filtre-reservation).

## Portée
Clé `offer::booking.profile.pending_count`, partagée : la carte de « Mes offres » (`OfferListing`) et la deuxième ligne
du lien « Calendrier » de la page de l'offre (`OfferSpaceMenu`), qui change donc aussi, par cohérence.

## Corollaires
Servi par le serveur : aucune nouvelle version de l'app.
