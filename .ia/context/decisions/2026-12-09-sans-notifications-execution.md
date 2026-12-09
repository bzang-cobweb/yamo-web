Remplacée en partie par : 2026-12-09-conversation-avis.md

# `2026-12-09` — Plus de table notifications : ce qui a été fait et décidé en route

Remplace (en partie) : 2026-11-19-contrat-centre-notifications.md (le centre de notifications, l'onglet, la conservation),
2026-12-08-onglets-messages-notifications.md (l'onglet « Notifications »), 2026-12-08-conversations-nettoyage.md
(`notification:prune`), 2026-12-08-conversations-lecture-et-bascule.md (la page d'une conversation par les anciens
écouteurs, les liens `open_link`), 2026-12-05-invitations-partenaire.md (répondre depuis la page de la notification),
2026-12-02-barre-mes-offres.md (l'onglet cloche de la barre), 2026-12-09-conversation-par-pages-et-mes-offres.md (le point
de la cloche de « Mes offres »)

- **Type** : décision (exécution du contrat validé `specs/2026-12-09-sans-notifications.md`)
- **Ce qui est retenu** :
  - **Alertes** : toutes les classes `Notification` partent par les canaux de l'utilisateur seulement (e-mail, SMS),
    avec un essai et trois relances à 1, 5, 15 minutes (`Modules\Notification\Concerns\RetriesDelivery`, domicile de la
    règle, utilisé aussi par `MessageReceived`). Plus de `toArray`, de fil ni d'auteur enregistré.
  - **Nouvelles étapes de la conversation d'une demande** (`BookingService`) : `reminder` (« C'est demain », non lue
    chez les deux), `review_invited` (« Avis du membre demandé », le mot du propriétaire en corps, non lue chez le membre),
    `guest_review_invited` (« Note du membre demandée », non lue chez le propriétaire).
  - **Invitations à rejoindre un partenaire** : « Invitations en attente » ouvre le sous-menu `invitations.{id}` :
    « Voir la page publique » (s'il peut la voir), « Accepter », « Refuser » ; répondue, annulée ou expirée, une ligne
    le dit (on y revient après « Accepter »).
  - **Page d'une conversation** : `Conversable::conversationPage()` remplace `conversationThread()` ; les écouteurs
    s'appellent `Add…ToConversation` et écoutent `ConversationSerializing` (qui porte `context`, les identifiants du
    sujet) ; plus de `DatabaseNotification` non enregistrée, d'ancienne clé de fil, ni de `ConversationThreads`.
  - **« Mes offres »** : l'onglet « Messages » de sa barre ouvre la liste `offer.messages` (`MyOfferConversationListing` :
    les conversations des demandes et des messages de ses offres), son point dès une non lue ; le compteur
    « réservations en attente » d'une carte désigne « Demandes reçues » de l'offre.
  - **Serveur** : plus de routes `v1/notifications`, de `NotificationThreads`, `NotificationFilters`, filtres de modules,
    ressources, `notification:prune`, canal `database` personnalisé, contrats de fil, ni des quatre `*MessageReceived`
    (leurs liens « Écrire » sont passés sur leurs formulaires : `BookingMessageForm::link`,
    `OfferMessageForm::replyLink`, `PartnerMessageForm::link`, `SubscriptionMessageForm::link`). Les commandes de remise à
    zéro comptent des conversations. Le module Notification garde ses textes, `ActorData`, `StatusBox`, `RetriesDelivery`.
  - **Migrations** : `2026_12_21_100000_drop_notifications_table` supprime la table (le retour arrière la recrée vide) ;
    les dix migrations qui ne réécrivaient que des notifications sont vidées, et celle des avis du voyageur perd son
    renommage de types (réponse de l'humain : « truncate the old don't migrate it »).
  - **App** : plus d'onglet « Notifications », d'écrans `/notifications…`, de liste, de marquage lu ; l'écran d'une
    conversation et ses composants restent ; la barre de section n'a plus d'écran `notifications`.
- **Décidé seul** :
  - une liste à part (`offer.messages`) plutôt qu'un filtre caché sur `conversations` : l'app ne transmet pas le filtre
    d'un onglet de liste, et la changer n'était pas nécessaire ;
  - les libellés des nouvelles étapes ci-dessus ;
  - la ligne « Voir la page publique » reprend le libellé de la page d'un partenaire.
- **Motif** : la table ne faisait que doubler les étapes des conversations.
- **Corollaires** : un compte sans e-mail ni SMS vérifiés n'est plus prévenu que par la pastille de « Messages » ; les
  alertes passées sont perdues (aucune reprise).
- **Portée** : web et app.
- **Tranché par** : l'humain (contrat) ; Claude (exécution)
