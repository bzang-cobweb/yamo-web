# Mes offres : le filtre « Demande » s'appelle « Réservation »

- **Date** : 2026-12-06
- **Type** : décision
- **Tranché par** : l'humain, dans le chat (« filtres mes offres changer label filtre demande par réservation »)

## Décision
Dans les filtres de « Mes offres », le filtre des statuts de réservation (`booking_status`, en puces) porte le libellé
« Réservation » (en : « Booking », de : « Buchung ») au lieu de « Demande ». Les options et leur effet ne changent pas.

## Motif
Le vocabulaire de l'app parle de réservations (liens « Réservations » de la page de l'offre, filtre « Type de
réservation »).

## Portée
Clé `offer::booking.profile.filter_booking_status`, utilisée seulement par `OfferListing::filters()`.

## Corollaires
Servi par le serveur : aucune nouvelle version de l'app.
