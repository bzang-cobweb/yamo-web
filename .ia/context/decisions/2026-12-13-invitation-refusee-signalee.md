# `2026-12-13` — Un refus d'invitation est signalé comme une acceptation

- **Type** : décision
- **Question posée** : « il se passe quoi quand un utilisateur accepte ou refuse une invitation ? », puis « oui signale le
  refus comme l'acceptation » (humain, chat du 2026-12-13).
- **Décision** : quand un invité refuse de rejoindre un partenaire, comme pour une acceptation (décision
  2026-12-05-invitation-acceptee-administrateurs) :
  - une étape « Invitation refusée » dans le fil du partenaire, de la part de l'invité, non lue chez celui qui l'a invité
    (sinon le premier administrateur) ;
  - l'alerte « Awa Ngono a refusé de rejoindre « Yamo ». » à celui qui l'a invité, puis aux autres administrateurs, par
    leurs canaux (e-mail, SMS).
  Les simples membres ne reçoivent pas l'alerte ; ils lisent l'étape dans le fil.
- **Mécanisme** : `PartnerNotifierService::memberDeclined`, sur la même règle que `memberJoined`
  (`invitationAnswered`) ; `PartnerMemberDeclined` reprend `PartnerMemberJoined` avec ses textes `invitation.declined_*`
  (fr, en, de) ; l'étape `member_declined`.
- **Portée** : serveur — `PartnerInvitationService::answer`, `PartnerNotifierService`, `PartnerMemberJoined`,
  `PartnerMemberDeclined`, `Partner::conversationStepLabel`, textes, test. Aucun changement d'app.
- **Tranché par** : humain.
