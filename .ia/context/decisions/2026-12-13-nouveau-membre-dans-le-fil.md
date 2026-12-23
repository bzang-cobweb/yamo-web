Remplacée en partie par : 2026-12-23-tout-lecteur-du-fil-averti.md
# `2026-12-13` — « Nouveau membre » : la phrase dans le fil pour tous, l'alerte à celui qui a invité seul

Remplace (en partie) : 2026-12-05-invitation-acceptee-administrateurs.md (les autres administrateurs alertés) ;
2026-12-13-invitation-refusee-signalee.md (idem pour un refus)

- **Type** : décision
- **Question posée** : « seul l'administrateur qui a invité reçoit l'alerte. Mais tous les autres membres doivent voir
  nouveau membre invité par xxx a rejoint xxxx dans le fil du partenaire » (humain, chat du 2026-12-13).
- **Décision** :
  - l'alerte (e-mail, SMS) d'une réponse à une invitation part à celui qui a invité, seul ; s'il n'est plus
    administrateur, au premier administrateur (décidé seul, pour que quelqu'un l'apprenne) ;
  - dans le fil du partenaire, tous les membres lisent l'étape avec sa phrase : « Nouveau membre » — « Awa Ngono a
    rejoint « Yamo » sur invitation de Paul Etoa. » ; un refus : « Invitation refusée » — « Awa Ngono a refusé de
    rejoindre « Yamo ». » ; la carte de « Messages » la cite aussi.
- **Mécanisme** : règle générale — `Conversable::conversationStepText()` (dans `HasConversation`, le message par
  défaut) ; le fil et la carte de « Messages » l'utilisent. Le partenaire compose la phrase à la lecture, dans la langue
  de celui qui lit, depuis les données de l'étape (`member_id`, `inviter_id`).
- **Portée** : serveur — `Conversable`, `HasConversation`, `ConversationPage`, `ConversationListing`, `Partner`,
  `PartnerNotifierService`, notifications, tests. Aucun changement d'app.
- **Tranché par** : humain.
