# `2026-12-04` — Une pastille de statut sur les notifications d'abonnement

- **Type** : décision
- **Complète** : 2026-12-04-filtre-type-abonnement.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « mettre une pastille de statut sur les notifications
  d'abonnement ».
- **Ce qui est retenu** : chaque notification d'abonnement porte la pastille du statut qu'elle annonce
  (`data.subscription_status`) : « En attente de paiement » en orange, « Validé » en vert, « Refusé » en rouge. Comme pour
  un partenaire (le statut notifié), et pas le statut réel comme une demande de séjour : la carte d'un fil est sa
  dernière étape, qui dit déjà où en est l'abonnement. Elle s'affiche sur la carte de l'onglet Notifications et dans
  « Info » de sa page.
- **Motif** : la demande ; le même statut que le filtre « Statut ».
- **Portée** : web : `SubscriptionNotificationFilter::tag()` ; test `SubscriptionTest` (les étapes espacées d'une
  minute : à la même seconde, la carte d'un fil pouvait être l'une ou l'autre). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat) ; statut notifié plutôt que réel par Claude.
