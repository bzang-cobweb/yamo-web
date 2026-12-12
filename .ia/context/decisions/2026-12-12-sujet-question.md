# `2026-12-12` — L'échange sur une offre devient une « question » : `offer_questions`, sujet `question`

- **Type** : décision
- **Question posée** : « renommer donc offer_messages en offer_questions et le topic question dans conversations »
  (humain, chat du 2026-12-12), après le nom « Question » du sujet (décision 2026-12-12-sujets-des-messages).
- **Décision** :
  - la table `offer_messages` devient `offer_questions`, le modèle `OfferMessage` devient `OfferQuestion` ;
  - le sujet des conversations `offer_message` devient `question` (`Conversation::TOPIC_QUESTION`), ainsi que la clé de
    son libellé (`conversation::list.topics.question`) et la clé du sujet dans le filtre de « Messages » ;
  - la migration `2026_12_23_100000_rename_offer_messages_to_offer_questions` renomme la table et met à jour
    `conversations.topic` et `conversations.subject_type` (le nom de classe, faute de morph map, décision
    2026-12-08-conversations-sans-morph-map) ; son retour arrière remet tout comme avant (vérifié sur MariaDB).
  - L'action d'écrire au propriétaire garde son nom : route `offers/{offer}/messages`, `OfferMessageController`,
    `OfferMessageRequest`, `OfferMessageForm` — on y envoie bien un message.
- **Motif** : la demande ; un seul nom pour la chose, de la base au libellé.
- **Portée** : serveur seulement ; l'app ne connaît ni la table, ni le modèle, ni la valeur du sujet (servis).
- **Corollaires** : les specs d'audit `.ia/memory/spec_conversations.json` et `spec_mes_offres.json` nomment encore
  `OfferMessage` : périmées sur ce point, à régénérer au prochain audit.
- **Tranché par** : humain.
