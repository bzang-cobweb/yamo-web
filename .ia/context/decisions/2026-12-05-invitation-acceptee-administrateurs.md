Remplacée en partie par : 2026-12-05-nouveau-membre-invite-par.md
Remplace en partie : 2026-12-05-invitations-partenaire.md (« pas de notification aux administrateurs quand l'invité répond »)

# `2026-12-05` — Les administrateurs sont prévenus quand un invité accepte

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « prévenir les administrateurs quand un invité accepte ».
- **Ce qui est retenu** :
  - accepter une invitation envoie `PartnerMemberJoined` dans le fil du partenaire : « Nouveau membre », « Awa Ngono a
    rejoint « … ». » (aussi en bulle, dont l'auteur est le nouveau membre) ;
  - comme les autres notifications du fil : dans l'onglet (et par ses canaux) de l'administrateur qui a invité, s'il
    l'est encore, sinon du premier administrateur ; les autres administrateurs par e-mail et SMS seulement ; ni le
    nouveau membre ni les membres simples ne la reçoivent, tous la lisent dans le fil ;
  - rien quand l'invité refuse, ni quand il était déjà rattaché entre-temps.
- **Motif** : l'administrateur sait que son invitation a abouti ; le nom n'apparaît qu'une fois l'invitation acceptée.
- **Portée** : `PartnerMemberJoined`, `PartnerNotifierService::memberJoined()`, `PartnerInvitationService::answer()`,
  `PartnerNotificationFilter`, traductions fr/en/de, `PartnerInvitationTest`. Aucun changement de l'app.
