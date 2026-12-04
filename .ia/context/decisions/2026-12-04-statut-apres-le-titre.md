# `2026-12-04` — Sur une carte de notification, la pastille juste après le titre

- **Type** : décision
- **Remplace** : 2026-11-20-statut-en-haut-a-droite.md (pour la carte de notification)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « cards mettre le statut après le titre ».
- **Ce qui est retenu** : sur la carte d'une notification, la pastille du statut suit le titre sur la même ligne
  (« Demande de séjour [En attente] », « Abonnement [Validé] »), au lieu d'être en haut à droite ; elle passe à la ligne
  si la place manque.
- **Motif** : la demande ; le titre n'étant plus que le type, il se lit avec son statut.
- **Portée** : app : `NotificationType` ; test `NotificationsScreen.test`. Rien sur le serveur. Une app pas encore
  redéployée garde la pastille à droite.
- **Tranché par** : l'humain (demande dans le chat).
