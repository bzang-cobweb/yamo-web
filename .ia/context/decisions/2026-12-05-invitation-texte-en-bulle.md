# `2026-12-05` — Le texte d'une invitation est en bulle sur sa page

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05, après avoir vu l'invitation dans le simulateur, où sa page
  ne montrait qu'une bulle « Invitation » : proposition d'y montrer son texte ; réponse : « Yes, add it ».
- **Ce qui est retenu** : `PartnerInvitationReceived` enregistre aussi son texte en `message` (« Vous êtes invité à
  rejoindre « … » : vous lirez ses messages et suivrez sa validation. ») : la page de l'invitation le montre en bulle,
  comme un message ; la carte garde son résumé.
- **Motif** : l'invité doit savoir à quoi il répond avant « Accepter » ou « Refuser ».
- **Portée** : `PartnerInvitationReceived`, `PartnerInvitationTest` ; les invitations déjà envoyées gardent l'ancienne
  bulle. Aucun changement de l'app.
