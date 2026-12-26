# 2026-12-25 — Dire qu'un séjour n'a pas eu lieu, et pouvoir le contester

Type : décision
Tranché par : l'humain, dans le chat (« Valider le contrat »), avec les trois recommandations du contrat
`specs/2026-12-25-sejour-qui-n-a-pas-eu-lieu.md`.

## Décision

- **Deux jours** après l'arrivée pour le dire, au plus tard le jour du départ ; l'annonceur comme le client.
- **Les nuits se libèrent tout de suite**, sans attendre une contestation.
- **Le client peut le dire aussi** ; il n'y a alors aucun avis, ni de lui ni de l'annonceur.
- L'autre conteste une fois, jusqu'à la date limite des avis ; l'équipe confirme ou rétablit, une fois pour toutes.

## Motif

Dès le jour de l'arrivée, personne n'annulait plus : les nuits d'un client absent restaient prises, et il pouvait noter un logement où il
n'était pas entré.

## Portée

- C'est une annulation comme les autres (`BookingService::markCancelled`), avec deux raisons de plus dans `BookingCancellationEnum`.
- Rétablie, la réservation garde sa raison d'annulation, pour l'historique : c'est son statut qui dit si elle est annulée.
- Le délai des avis part de la décision quand elle vient après la fin du séjour : `Booking::reviewDeadline()` et `Booking::REVIEWS_FROM`.

## Corollaires

- Rétablir pendant le séjour refuse les demandes en attente sur ses nuits, comme une acceptation.
- Pour décider, il faut voir les réservations (`offers.view`) et pouvoir modifier les comptes (`users.update`).
- Au rétablissement, l'équipe n'est pas avertie d'un membre suspendu ou supprimé, d'une nuit bloquée ni d'une annonce retirée entre-temps, et
  la page garde « Annulée le » : laissé ainsi par l'humain le 2026-12-26, car rare. À rouvrir si les contestations deviennent fréquentes.
