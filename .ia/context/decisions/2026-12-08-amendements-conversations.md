# `2026-12-08` — Amendements au contrat « Conversations » après l'audit, validés

Complète : 2026-12-08-contrat-conversations.md, 2026-12-08-onglets-messages-notifications.md

- **Type** : décision
- **Question posée** : l'audit des fils (`.ia/runs/2026-12-08-conversations/01-auditor-fils.md`) a relevé des écarts ;
  amendements proposés par Claude, discutés dans le chat le 2026-12-08, validés : B (« non une discussion pour tous les
  abonnements », `topic` renommé `validation` pour le fil d'un partenaire), C (« je souhaite /conversations/[uuid] »),
  puis « Oui, valide A, D et E ».
- **Ce qui est retenu** :
  - **A.** Les étapes s'enregistrent une fois, dans `conversation_messages` (`type` message | event, `event`, `body`
    nullable pour le mot de l'étape, `data` JSON gardé à la demande de l'humain) ;
  - **B.** `topic` (`booking`, `offer_message`, `subscription`, `validation`), unique (`topic`, `subject_type`,
    `subject_id`) ; une conversation d'abonnement par offre ou partenaire, pour tous ses abonnements ;
  - **C.** `uuid` et écran `/conversations/[uuid]` dans l'app ;
  - **D.** des non lues seulement pour les destinataires d'aujourd'hui ;
  - **E.** au découpage : les règles qui lisent les notifications, le back-office des abonnements, les commandes de
    reset, `BookingPolicy::message` par `acceptsMessages()`, `MessageReceived` par e-mail et SMS, « Terminée » reste une
    pastille, l'invitation d'un partenaire reste une alerte.
  - Et `offer_messages` (un échange visiteur–offre) comme sujet, à la place de `with_user_id` ; la table
    `conversation_messages`.
- **Tranché par** : l'humain
