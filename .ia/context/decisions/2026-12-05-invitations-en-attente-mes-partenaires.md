# `2026-12-05` — « 1 invitation en attente » sous « Mes partenaires »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « Ou est-ce qu'un membre voit ses invitations reçues des
  partenaires ? » ; réponse : seulement dans « Notifications » ; deux propositions ; « deuxième option » (une pastille sur
  « Mes partenaires ») ; puis, une pastille à toucher demandant une nouvelle version de l'app : « Text only, server » ;
  puis « enlever la note dans mes partenaires ».
- **Ce qui est retenu** :
  - dans « Mon espace », sous « Mes partenaires », la ligne grise « 1 invitation en attente » (« 2 invitations en
    attente »…) quand le compte a des invitations ouvertes ; sinon aucune ligne ;
  - à lire seulement : l'invitation s'ouvre depuis « Notifications » ; `PartnerInvitation::pendingLabel()` porte le
    compte et le libellé (fr/en/de).
- **Motif** : une invitation ouverte ne se perd plus parmi les notifications ; sans nouvelle version de l'app.
- **Portée** : `PartnerInvitation`, `PartnerServiceProvider` (description du lien), traductions, `PartnerInvitationTest`. Une pastille qui ouvre l'invitation demanderait une nouvelle version de l'app.
