# `2026-12-05` — « Info » d'une notification d'abonnement : le même statut qu'en tête

- **Type** : décision
- **Complète** : 2026-12-05-fil-abonnement-statut-carte.md
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : le panneau « Info » d'un abonnement validé montrait
  « Validé » quand l'en-tête montrait « Affiché jusqu'au … » ; proposition : le même statut dans « Info » ; réponse :
  « oui, même statut dans Info ».
- **Ce qui est retenu** : sur la page d'une notification d'abonnement, la pastille de « Info » (`tag`) est celle de
  l'en-tête : validé, la pastille d'affichage de la carte ; en attente ou refusé, le statut de l'abonnement. Seulement
  sur la page (l'événement du fil) : les cartes de la liste des notifications gardent leur pastille.
- **Portée** : `AddSubscriptionToNotificationThread`, tests ; aucun changement de l'app.
- **Tranché par** : humain
