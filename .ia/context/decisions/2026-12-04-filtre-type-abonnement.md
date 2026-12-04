# `2026-12-04` — « Abonnement » dans le filtre « Type » des notifications, avec ses statuts

- **Type** : décision
- **Complète** : 2026-12-04-abonnements-dans-mes-offres.md, 2026-11-24-notifications-types-groupes-statut.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « ajouter un type abonnement dans le filtre des
  notifications ».
- **Ce qui est retenu** : le module Subscription inscrit son filtre (`SubscriptionNotificationFilter`) : le type
  « Abonnement » (la classe `SubscriptionNotification`), proposé quand le compte en a, dans « Notifications » et dans
  l'onglet Notifications de « Mes offres » (ajouté à la vue restreinte `my_offers`). Ses statuts dans le filtre « Statut »
  commun : « En attente de paiement », « Validé », « Refusé » (`subscription_pending`…), le statut que la notification
  annonce (`data.subscription_status`), comme pour un partenaire. Ni pastille, ni titre recalculé.
- **Motif** : la demande.
- **Portée** : web : `SubscriptionNotificationFilter`, `SubscriptionServiceProvider`, `OfferNotificationFilter::scope()` ;
  tests `SubscriptionTest`, `NotificationFiltersTest`. Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat).
