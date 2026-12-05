# `2026-12-05` — La carte d'une invitation s'appelle « Partenaire invitation »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « Notifications cards partenaire invitation au lieu de
  invitation ».
- **Ce qui est retenu** : le titre de la carte d'une invitation dans « Notifications » (et de son étape dans le fil) est
  « Partenaire invitation » (en : « Partner invitation », de : « Partner-Einladung », clé `invitation.card_title`), comme
  « Partenaire accepté » ; le sous-titre de sa page reste « Partenaire · Invitation ».
- **Motif** : la carte dit de quel type est la notification, comme les autres notifications d'un partenaire.
- **Portée** : `PartnerInvitationReceived`, `PartnerNotificationFilter::title()`, traductions fr/en/de,
  `PartnerInvitationTest` ; les invitations déjà reçues gardent leur titre enregistré. Aucun changement de l'app.
