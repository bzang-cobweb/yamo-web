# `2026-12-04` — Plus de compteur « Paiement en attente » sur les cartes

- **Type** : décision
- **Remplace en partie** : 2026-12-03-abonnements.md (le compteur orange « Paiement en attente » de la carte)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « enlever paiement en attente dans les cards ».
- **Ce qui est retenu** : les cartes de « Mes offres » et de « Mes partenaires » n'ont plus le compteur « Paiement en
  attente ». Un abonnement en attente se suit dans la page « Abonnement » (menu de la carte, la pastille « En attente de
  paiement ») et dans son fil (onglet Notifications). Le lien de ce compteur et son libellé sont retirés du code.
- **Motif** : la demande ; la carte garde la pastille de sa période, sans signal de paiement.
- **Portée** : web : `ExtendAction`, `SubscriptionService` (`requestNotificationLink()` retiré), traductions ; test
  `SubscriptionTest`. Rien dans l'app.
- **Tranché par** : l'humain.
