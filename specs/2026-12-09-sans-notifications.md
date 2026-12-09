# Plus de table `notifications` ni d'onglet « Notifications »

Validation : oui, par l'humain dans le chat le 2026-12-09 (« Validate »), avec les réponses aux questions ci-dessous

## Demande

Dans le chat, le 2026-12-09, après le chantier des conversations : « why i need notifications anymore ? », puis, entre
« les étapes n'écrivent plus dans `notifications` » et « tout retirer », « Remove it entirely ».

## Ce que j'ai compris

Les messages et les étapes vivent dans les conversations (`specs/2026-12-08-conversations.md`). La table
`notifications` (canal `database` de Laravel) ne fait plus que doubler les étapes, sauf pour quatre alertes sans
équivalent. On la retire, avec l'onglet « Notifications » de l'app :

- **ce que l'app montre** vient des conversations (onglet « Messages », sa pastille, les pages) et des pages existantes
  (une demande, un partenaire, « Avis ») ;
- **ce qui prévient** reste les classes `Notification` de Laravel, par e-mail et SMS (le push viendra plus tard), selon
  les réglages de l'utilisateur (`NotificationSettings`) ;
- **les quatre alertes sans équivalent** trouvent une place : le rappel de la veille et les deux invitations à donner un
  avis deviennent des étapes de la conversation de la demande ; l'invitation à rejoindre un partenaire s'accepte ou se
  refuse depuis « Invitations en attente », qui ouvre directement ses formulaires (ils existent déjà).

Cartographie de l'existant : `.ia/memory/spec_notifications_removal.md` (audit du 2026-12-09).

## Découpage

1. **Les alertes ne s'écrivent plus en base.** `BookingNotification` (5 étapes), `PartnerNotification` (4),
   `PartnerMemberJoined`, `SubscriptionNotification` perdent le canal `database` et gardent e-mail et SMS, avec les
   relances espacées de `MessageReceived`. `BookingReminder`, `BookingReviewInvitation`, `GuestReviewInvitation`
   enregistrent une étape dans la conversation de la demande (`reminder`, `review_invited`, `guest_review_invited`, le
   mot du propriétaire en corps), puis préviennent par e-mail et SMS. Les quatre classes `*MessageReceived` mortes
   sont supprimées (leurs `writeLink()` / `replyLink()` déplacés vers les sujets).
2. **Invitations à rejoindre un partenaire** : « Invitations en attente » liste les invitations ouvertes du compte et
   ouvre « Accepter » / « Refuser » (formulaires `partner.invitation.accept` / `decline`) ; `PartnerInvitationReceived`
   part par e-mail et SMS seulement.
3. **La page d'une conversation sans transition** : les 7 écouteurs de `NotificationThreadSerializing` (en-tête,
   lignes, « Info », « Écrire », « Administrateur »…) passent sur `ConversationSerializing` et lisent le sujet
   directement ; plus de `DatabaseNotification` non enregistrée ni d'ancienne clé de fil
   (`Conversable::conversationThread` retiré). `ConversationThreads` (préfixes de fil) est retiré s'il ne sert plus.
4. **« Mes offres »** : l'onglet cloche de la barre devient « Messages » (les conversations de ses offres, le point dès
   une non lue) ; le compteur « réservations en attente » ouvre « Demandes reçues » filtré sur l'offre et sur
   « En attente ».
5. **Le serveur sans notifications en base** : les 5 routes `v1/notifications`, `NotificationThreads`,
   `NotificationFilters`, les 3 `*NotificationFilter`, les ressources, `notification:prune` et sa planification sont
   retirés ; les commandes `booking:reset`, `partner:reset`, `partner:start-threads`, `conversations:reset` et
   `DemoSeeder` n'écrivent ni ne lisent plus la table ; une migration supprime `notifications` (le retour arrière la
   recrée, vide). Ce qui reste du module Notification (réglages, `ActorData`, `DisplayTime`, textes partagés) est gardé
   ou déplacé là où il sert.
6. **L'app** : l'onglet « Notifications », sa pastille, les écrans `/notifications`, `/notifications/[id]`,
   `/notifications/filtered`, `NotificationsScreen`, `useUnreadCount`, `useMarkRead`, `useNotifications` et l'écran
   `notifications` des barres de section sont retirés ; l'écran d'une conversation et ses composants restent.
   **Modification de l'app** : à accorder avec ce contrat.
7. **Démo, tests, décisions, bilan** ; vérifié sur MariaDB (migrations aller et retour, remises à zéro).

## Critères de succès (état observable)

- La table `notifications` n'existe plus ; aucune classe n'utilise le canal `database` ; `migrate:fresh` puis la suite
  de tests passent.
- Chaque étape d'une demande, d'un partenaire ou d'un abonnement est une ligne de sa conversation et prévient ses
  destinataires par leurs canaux (e-mail, SMS), relancée en cas d'échec.
- Le rappel de la veille et les deux invitations à donner un avis apparaissent comme étapes de la conversation de la
  demande, non lues chez leur destinataire ; le mot du propriétaire y est gardé.
- Un compte invité à rejoindre un partenaire voit l'invitation dans « Invitations en attente » et l'accepte ou la refuse
  depuis là.
- L'app n'a plus d'onglet « Notifications » ; « Messages » et sa pastille couvrent tout ce qui demande l'attention ;
  aucun lien servi ne mène à `/notifications…`.
- La page d'une conversation se sert sans `DatabaseNotification` ni ancienne clé de fil, à l'identique pour le lecteur
  (en-tête, lignes, « Info », « Écrire », « Administrateur »).
- Les suites web et app passent ; vérifié sur MariaDB.

## Questions tranchées (2026-12-09)

1. **Le rappel de la veille** : une étape de la conversation de la demande, plus e-mail et SMS.
2. **Les anciennes migrations** : réponse « truncate the old don't migrate it ». Lu ainsi : les migrations déjà jouées
   perdent ce qui déplace ou écrit des notifications (rien n'est repris), et la table est supprimée vide ; modifier ces
   migrations est accordé par cette réponse.
3. **La barre de « Mes offres »** : l'onglet cloche devient « Messages », filtré sur ses offres, avec le point.
4. **Dépendances** : aucune.

## Risques

- La page d'une conversation repose aujourd'hui sur les écouteurs du module Notification : l'étape 3 est la plus
  délicate, à faire à l'identique (tests de rendu avant et après).
- `migrate:fresh` et la suite de tests dépendent d'anciennes migrations qui touchent la table (question 2).
- Les invitations à rejoindre un partenaire deviennent inaccessibles si l'étape 2 n'est pas livrée avant la suppression.
- Taille : environ 70 fichiers web et 33 de tests, 20 fichiers app et 16 de tests.

## Ce que j'ai décidé seul

- « Messages » de la barre de « Mes offres » est une liste à part (`offer.messages`, `MyOfferConversationListing`) : l'app
  ne transmet pas le filtre d'un onglet de liste, et la changer n'était pas nécessaire.
- Les libellés des nouvelles étapes : « C'est demain », « Avis du membre demandé », « Note du membre demandée ».
- « Invitations en attente » ouvre un sous-menu par invitation (`invitations.{id}` : voir, accepter, refuser) ; une
  invitation fermée y montre une ligne d'état (on y revient après avoir répondu).
- Les relances espacées (`RetriesDelivery`) s'appliquent à toutes les alertes, plus seulement aux messages.
- Les liens « Écrire » des quatre classes de message supprimées sont passés sur leurs formulaires ; les écouteurs ont
  été renommés `Add…ToConversation`.
- Le module Notification reste, réduit à ses textes, `ActorData`, `StatusBox`, `RetriesDelivery`.

## Ce qui a été fait

- Les 7 étapes du découpage (décision 2026-12-09-sans-notifications-execution), plus, en route, à la demande de
  l'humain : les messages précédents chargés automatiquement en remontant (décision
  2026-12-09-conversation-par-pages-et-mes-offres), les cartes de « Messages » sans image puis avec l'autre partie en
  petit, sa date dessous (décisions 2026-12-09-cartes-messages-sans-image et 2026-12-09-cartes-messages-avatar).
- Correctifs trouvés par la réparation des tests et la vérification : la page d'une demande la lisait deux fois
  (`BookingCache::remember`) ; le compteur « en attente » filtre sur le statut ; restes `inTab`, `rewritten`, noms de
  liste `notifications`, lien mort, commentaires et textes périmés retirés.
- Suites : web 1227 tests, app 649 ; MariaDB : table absente, migration jouée aller et retour, remises à zéro,
  `conversations:recount --dry-run` à 0. Vérification indépendante : GO (0 bloquant, 0 majeur). Essai au simulateur
  (iPhone 17) : onglets, liste « Messages », pages chargées en remontant, cartes.

## Ce que je n'ai pas vérifié

- Android (maintien de la position au chargement des messages précédents, nouvelle carte).
- L'envoi réel d'e-mails et de SMS, et les relances de la file (tests seulement).
- Les remises à zéro et `migrate:fresh` rejoués par la vérification indépendante sur MariaDB (faits par moi seul).

## Ce qui reste en suspens

- App : textes servis devenus inutiles (`tabs.notifications`, `notifications.title`, `markAllRead`, `empty`, `search`,
  `noResults`, `history`, `requests`), types morts de `features/notification/types.ts`, fixtures de tests qui servent
  encore `/notifications/<id>` ; le dossier `features/notification` et `NotificationDetailScreen` désignent désormais une
  conversation (à renommer un jour).
- Textes serveur restés sans usage : `offer.section.notifications`, `booking.notify.reminder.title`.
- `history_more.label` n'est plus lu par l'app.
- La conversation de démonstration entre Awa et le premier visiteur porte 117 messages de test (MariaDB) ;
  `conversations:reset --force` les retire.
- `storage/junit.xml`, sortie de la suite, ne se commite pas.
