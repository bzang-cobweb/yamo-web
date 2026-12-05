# `2026-12-05` — « 1 invitation en attente » ouvre d'abord la liste des invitations

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « ouvre d'abord la liste des notifications en attente ».
- **Ce qui est retenu** :
  - « 1 invitation en attente », sur « Mes partenaires » (le lien sous la recherche, décision
    2026-12-05-lien-sous-la-recherche), ouvre « Invitations en attente », un sous-menu servi
    (`/profile/menu/invitations.received`, `ReceivedInvitationsMenu`) : une ligne par invitation ouverte du compte, de la
    plus ancienne à la plus récente, le nom du partenaire et « Expire le … » ; une ligne ouvre la page de l'invitation
    (`/notifications/{id}`, `PartnerInvitation::notificationLink()`), où il répond ; sans invitation, « Aucune invitation
    en attente. » ;
  - même avec une seule invitation, la liste d'abord.
- **Motif** : voir toutes ses invitations avant d'en ouvrir une. Un sous-menu servi s'ouvre sans nouvelle version de l'app.
- **Portée** : `ReceivedInvitationsMenu`, `PartnerServiceProvider`, `PartnerInvitation`, `PartnerInvitationTest`.
