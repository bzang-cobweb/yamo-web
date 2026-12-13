# `2026-12-13` — « Invitations reçues » pour celles du compte, « Invitations en attente » pour celles d'un partenaire

- **Type** : décision
- **Question posée** : « alors renommer les invitations reçues par ton compte en invitations reçues » (humain, chat du
  2026-12-13), après confusion entre les invitations reçues par un compte et celles envoyées par un partenaire.
- **Décision** : les invitations ouvertes reçues par le compte s'appellent « Invitations reçues » :
  - sous « Mes partenaires » dans « Mon espace » : « 1 invitation reçue », « 2 invitations reçues » ;
  - le lien sous la recherche de « Mes partenaires » et le titre de leur liste : « Invitations reçues » ;
  - sans invitation : « Aucune invitation reçue. ».
  Celles envoyées par un partenaire (menu de « Membres », leur liste, une invitation) gardent « Invitations en
  attente ».
- **Portée** : `PartnerInvitation::pendingLabel`, `MyPartnerListing::topLinkFor`, `ReceivedInvitationsMenu`, textes
  `invitation.received*` (fr, en, de ; `pending_count` remplacé par `received_count`), test.
- **Tranché par** : humain.
