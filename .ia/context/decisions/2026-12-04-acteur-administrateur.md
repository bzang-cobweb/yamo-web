Remplacée par : 2026-12-09-back-office-nom-app.md


# `2026-12-04` — Dans les notifications, un compte du back-office est « Administrateur »

- **Type** : décision
- **Complète** : 2026-11-19-carte-notification.md, 2026-12-04-fil-abonnement-etapes.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « Les notifications de l'utilisateur backoffice mettre
  juste Administrateur à la place du nom pour le moment c'est vide ».
- **Ce qui est retenu** : quand qui agit dans une notification (sur sa carte, dans son fil) est un compte du back-office
  (super administrateur, ou permission d'accès au back-office), il est montré « Administrateur », initiale « A », sans
  photo ni page (`ActorData::forNotification()`) ; les autres comptes, leur nom comme avant. Les étapes « Abonnement
  validé » et « Abonnement refusé » ont désormais pour auteur le compte qui les a traitées (`processed_by`), donc
  « Administrateur ». « Pour le moment » : un nom d'équipe réglable pourra le remplacer.
- **Motif** : les comptes du back-office n'ont souvent pas de nom (l'acteur était vide) ; les membres n'ont pas à les
  connaître.
- **Portée** : web : `ActorData`, `NotificationResource`, `SubscriptionNotification`, traductions ; test
  `SubscriptionTest`. Les étapes déjà envoyées d'un abonnement n'ont pas d'auteur (complétées en base locale). Rien
  dans l'app.
- **Tranché par** : l'humain.
