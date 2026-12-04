# `2026-12-04` — La carte d'un message d'abonnement porte le statut réel de l'abonnement

- **Type** : décision
- **Complète** : 2026-12-04-carte-type-abonnement.md, 2026-12-04-pastille-abonnement.md
- **Question posée** : constat sur la liste : une carte de message d'abonnement disait « Abonnement » sans pastille ;
  proposé d'y mettre le statut réel de l'abonnement plutôt que le mot « Message » ; l'humain, dans le chat, le
  2026-12-04 : « oui fais le 1 ».
- **Ce qui est retenu** : la carte d'un message d'abonnement (du propriétaire ou de l'équipe) porte la pastille du statut
  réel de son abonnement, lu à l'affichage : « Abonnement [En attente de paiement] », « [Validé] », « [Refusé] ». Les
  autres notifications d'abonnement gardent le statut qu'elles annoncent ; le filtre « Statut » reste celui des étapes.
- **Motif** : garder « le type en titre, le statut à côté » sur toutes les cartes ; le texte montre déjà que c'est un
  message.
- **Portée** : web : `SubscriptionNotificationFilter::tag()` ; test `SubscriptionTest`. Rien dans l'app.
- **Tranché par** : l'humain.
