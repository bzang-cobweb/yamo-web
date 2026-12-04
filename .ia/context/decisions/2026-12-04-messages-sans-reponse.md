# `2026-12-04` — Au back-office, les messages d'abonnement sans réponse sont signalés

- **Type** : décision
- **Complète** : 2026-12-04-messages-abonnement.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « où est-ce qu'on voit les notifications des abonnements
  dans le backoffice ? » ; deux pistes proposées (signaler les messages sans réponse dans la liste des abonnements, ou la
  cloche de notifications du back-office) ; réponse : « fais la première piste ».
- **Ce qui est retenu** : un abonnement attend une réponse quand son dernier message vient de son propriétaire
  (`SubscriptionMessages::isAwaitingReply()`, lu dans les notifications de message). Dans Paiements › Abonnements :
  l'action « Messages » est orange avec la pastille « À répondre » ; un filtre « Messages sans réponse », quel que soit
  le statut ; le compteur du menu compte les abonnements à traiter (en attente de paiement ou à répondre, chacun une
  fois), son infobulle le détaille (« 1 en attente de paiement, 1 message sans réponse »). La réponse de l'équipe les
  retire.
- **Motif** : la demande ; l'équipe voit ce qui attend, sans cloche de notifications.
- **Portée** : web : `SubscriptionMessages`, `UserSubscriptionResource`, `UserSubscriptionTable`, traductions ; test
  `UserSubscriptionResourceTest`. Rien dans l'app.
- **Corollaires** : la liste s'ouvre filtrée sur « en attente de paiement » ; pour voir un abonnement validé à répondre,
  retirer ce filtre (le compteur du menu, lui, le compte).
- **Tranché par** : l'humain.
