Remplace en partie : 2026-12-05-invitation-acceptee-administrateurs.md (le texte de « Nouveau membre »)

# `2026-12-05` — « Jean Mbarga a rejoint « Yamo » sur invitation de Awa Ngono. »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « partenaire accepté devient Jean Mbarga a rejoint le
  groupe sur invitation de Awa Ngono » ; lu comme le texte de « Nouveau membre » (« Jean Mbarga a rejoint « Yamo ». ») ;
  la bulle « Partenaire accepté » (validation par l'équipe) ne change pas ; puis « garder a rejoint Yamo au lieu du
  groupe ».
- **Ce qui est retenu** : le texte (bulle, carte, e-mail) de `PartnerMemberJoined` est « :name a rejoint « :partner »
  sur invitation de :inviter. » (en : « … joined “…” at the invitation of … », de : « … ist „…“ auf Einladung von …
  beigetreten. ») ; l'administrateur qui a invité est gardé dans `inviter_id` ; son compte supprimé : « :name a rejoint
  « :partner ». ».
- **Motif** : les membres savent qui a fait entrer le nouveau membre.
- **Portée** : `PartnerMemberJoined`, `PartnerNotifierService::memberJoined()`, `PartnerNotificationFilter::forReader()`,
  traductions fr/en/de, `PartnerInvitationTest`.
