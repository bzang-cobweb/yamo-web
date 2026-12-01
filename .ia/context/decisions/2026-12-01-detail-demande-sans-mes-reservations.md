# `2026-12-01` — La page d'une demande n'a plus de bouton « Mes réservations »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « enlever le bouton mes réservations dans détail
  notification d'une offre ».
- **Ce qui est retenu** : `BookingThreadDetailsService` ne sert plus le lien « Mes réservations » au membre qui a fait
  la demande. Restent, selon l'état : « Modifier » (en attente, avec « Annuler » à côté), « Laisser un avis »
  (terminée, sans avis). Sans autre bouton, « Annuler » (encore annulable) devient le bouton de la barre du bas, que
  l'app n'affiche qu'avec un bouton principal. Le propriétaire ne change pas. La notification garde son lien vers
  « Mes réservations » dans ses données ; seule la page de la demande le retire.
- **Motif** : la demande ; « Annuler » promu : décidé seul, pour ne pas le perdre.
- **Portée** : web (`BookingThreadDetailsService`, `BookingThreadTest`) ; un commentaire de l'app.
- **Tranché par** : l'humain (demande dans le chat) ; « Annuler » promu : décidé seul.
