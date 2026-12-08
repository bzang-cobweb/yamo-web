# `2026-12-08` — Une aide de champ peut être servie en rouge ; « Les demandes sélectionnées seront refusées. » l'est

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « est-ce que le champ helper peut devenir le champ
  erreur ? », précisé : « je veux juste que le helper s'affiche en rouge sans changer le helper de base », et « le
  helper et l'erreur sont 2 champs différents et peuvent s'afficher en même temps ».
- **Ce qui est retenu** :
  - Serveur : `Field::helpDanger()` sert `help_tone: danger` ; sans lui, rien ne change.
  - App : `FieldShell` montre une aide `danger` en rouge (la couleur des erreurs) ; l'erreur reste une ligne à part,
    dessous, et les deux peuvent s'afficher ensemble.
  - « Accepter » : l'aide des séjours en conflit (« Les demandes sélectionnées seront refusées. ») est en rouge ; celle
    des autres visites du jour reste grise.
- **Portée** : web (`packages/form` `Field`, `BookingAcceptForm`) ; app (`FieldShell`, types) : une nouvelle version,
  à la demande.
- **Tranché par** : l'humain
