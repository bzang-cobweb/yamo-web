Remplacée en partie par : 2026-12-04-abonnements-partenaire-fil-de-groupe.md (les partenaires)

# `2026-12-04` — Les notifications d'abonnement en fils : `subscription:offer:x`, `subscription:partner:x`

- **Type** : décision
- **Complète** : 2026-12-03-abonnements.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « les notifications subscriptions un thread
  subscription:offer:x pour les offres et un thread subscription:partner:x pour les partenaires ».
- **Ce qui est retenu** : les notifications d'abonnement d'une offre (à payer, validée, refusée) font un fil,
  `subscription:offer:{id}`, celles d'un partenaire un autre, `subscription:partner:{id}` : une carte dans l'onglet
  Notifications, son suivi sur sa page. Le type vient de `SubscribableTypes` ; une cible disparue : pas de fil.
- **Motif** : la demande.
- **Portée** : web : `SubscriptionNotification` (`HasNotificationThread`, `threadOf()`) ; test `SubscriptionTest`.
  Les notifications déjà envoyées restent sans fil. Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat).
