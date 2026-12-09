Remplacée en partie par : 2026-12-09-sans-notifications-execution.md ; 2026-12-09-cartes-messages-sans-image.md ; 2026-12-09-filtre-messages-offres-partenaires.md

# `2026-12-08` — Conversations, étape 5 : la lecture et la bascule

Complète : 2026-12-08-contrat-conversations.md, 2026-12-08-amendements-conversations.md,
2026-12-08-onglets-messages-notifications.md

- **Type** : décision (exécution du contrat validé)
- **Question posée** : « passe à l'étape 5 », puis « Oui, continue » (l'humain, dans le chat, le 2026-12-08).
- **Ce qui est retenu** :
  - **Serveur** : `GET /api/v1/conversations/{uuid}` sert une conversation à la forme de la page d'une notification
    (`ConversationPage`) ; ses lignes viennent de la conversation, le reste (en-tête, lignes, « Info », « Écrire ») des
    écouteurs des fils d'aujourd'hui, appelés avec l'ancienne clé du fil du sujet (`Conversable::conversationThread`,
    transition) ; l'ouvrir la lit ; plus d'« Écrire » quand le sujet ne l'accepte plus. `GET …/unread-count` : la pastille.
    La liste servie `conversations` : l'onglet « Messages ».
  - **App** : l'écran `/conversations/[uuid]` (l'écran d'une notification, sa source changée) ; l'onglet « Messages »,
    avant « Notifications », la pastille dès un message non lu (un point, comme la cloche) ; une carte de
    « Notifications » ouvre la conversation de son fil (`open_link`).
  - **Bascule** : un message n'écrit plus de notification (demande, offre, partenaire, abonnement) ; il prévient par
    `MessageReceived` (e-mail, SMS). Tous les liens vers un fil mènent à `/conversations/{uuid}` ; les non lues des cartes
    et des pages viennent des conversations ; `OfferPolicy::message`, `MemberVisibility::wrote`,
    `PartnerNotifierService::author()` et le back-office des abonnements (`SubscriptionMessages`, messages avec
    `subscription_id` et `from_team`) lisent les conversations ; `partner:start-threads` ouvre la conversation de
    validation ; un membre ajouté à un partenaire lit sa conversation (la politique l'y ajoute).
  - Les étapes gardent leur notification (l'alerte de l'onglet « Notifications ») ; la carte d'une demande, d'un
    partenaire, d'un abonnement ouvre sa conversation.
- **Décidé seul** : la pastille de « Messages » est un point (comme la cloche), pas un nombre ; « Messages » de la page
  d'une offre ouvre la liste des conversations, l'offre et le sujet « Messages sur une offre » choisis.
- **Pas fait** : la reprise des fils existants (étape 6) ; « Mes offres » compte encore les alertes non lues des demandes.
- **Portée** : web (modules Conversation, Offer, Partner, Subscription, Notification) ; app (écran, onglet, ouverture des
  cartes) : modification accordée.
- **Tranché par** : l'humain (contrat et amendements) ; Claude (exécution)
