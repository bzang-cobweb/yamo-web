# `2026-12-05` — Fil d'abonnement : la demande sans date d'expiration

Remplace : 2026-12-04-fil-abonnement-etapes.md (en partie : « expire le … » sur l'étape de la demande)

- **Type** : décision
- **Question posée** : « demande d'abonnement dans le fil enlève la date d'expiration ».
- **Ce qui est retenu** : l'étape « Demande d'abonnement » du fil dit « Demande d'abonnement · 3 mois · 13 500 FCFA », sans « expire le … ». La notification d'une demande n'enregistre plus `expires_on` (les anciennes le gardent, plus lu) ; le texte `subscription::subscription.notify.expires` est retiré (fr, en, de). L'étape « Abonnement validé » garde « jusqu'au … ».
- **Motif** : demande de l'humain ; servi, aucune version de l'app.
- **Portée** : `SubscriptionNotification`, `SubscriptionNotificationFilter::step()`.
- **Corollaires** : `SubscriptionTest::test_the_notifications_filter_has_a_subscription_type_and_its_statuses`.
- **Tranché par** : humain, 2026-12-05
