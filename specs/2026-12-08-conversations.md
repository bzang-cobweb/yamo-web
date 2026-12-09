# Conversations séparées des notifications

Validation : oui, par l'humain dans le chat le 2026-12-08 (« Oui, valide »), avec les réponses recommandées aux cinq
questions

## Demande

Dans le chat, le 2026-12-08 : « pourquoi lier le fil aux notifications qui vont souvent être supprimées après x temps ?
quelle autre solution pour le fil », puis, après la structure proposée, « write the contract for the conversations
chantier ».

## Ce que j'ai compris

Aujourd'hui, le fil d'une demande, d'un partenaire, d'un abonnement et d'un message sur une offre est fait de lignes de
`notifications` (une par destinataire, étapes et messages mêlés), regroupées par `thread`. Supprimer les alertes
(`booking:prune-threads`) supprime donc l'historique ; les listes cherchent dans `notifications.data` (JSON, non indexé).

On sépare :

- **la conversation** (l'historique, à garder) : deux tables à elle, `conversations` et `conversation_messages`, plus
  `conversation_participants` ;
- **la notification** (l'alerte, éphémère) : `notifications` ne garde que les alertes qui n'ont pas d'autre place (une
  demande acceptée, une invitation à donner son avis, un événement d'abonnement ou de partenaire) ; un nouveau message
  alerte par push, e-mail ou SMS selon les préférences, **sans ligne** dans `notifications`.

### Structure

```
offer_messages
  id, offer_id → offers (cascade), user_id → users (cascade : le visiteur), timestamps ;
  unique (offer_id, user_id)
  (l'échange d'un visiteur avec le propriétaire d'une offre, « Envoyer un message » : le sujet de sa conversation)

conversations
  id, uuid (unique), topic (booking, offer_message, subscription, validation), subject_type (la classe du sujet),
  subject_id,
  last_message_at (nullable), timestamps ;
  unique (topic, subject_type, subject_id)

conversation_participants
  conversation_id → conversations (cascade), user_id → users (cascade), role (member, owner, admin…),
  last_read_at (nullable), unread_count (défaut 0) ; clé primaire (conversation_id, user_id) ; index (user_id)

conversation_messages
  id, conversation_id → conversations (cascade), user_id → users (null on delete : « Compte supprimé »),
  type (message | event), event (nullable), body (text, nullable), data (json, nullable),
  timestamps ; index (conversation_id, created_at, id)
```

- **Les étapes ne sont pas stockées** : « Demande envoyée », « Acceptée », « Refusée », « Annulée », « Modifiée »,
  « Terminée » se déduisent de la demande (`created_at`, `answered_at`, `cancelled_at`, `status`, messages
  d'acceptation, de refus, d'annulation) ; de même pour un abonnement ou un partenaire.
- **L'identité d'une conversation** : son sujet seul ; l'index unique garantit une seule conversation par sujet, deux
  premiers messages simultanés compris. Le message d'un visiteur sur une offre a pour sujet son `OfferMessage` (l'offre
  et le visiteur, une ligne par couple, créée au premier message) : plus besoin de distinguer les visiteurs dans
  `conversations` (demande de l'humain du 2026-12-08, à la place de `with_user_id`).
- **Les sujets implémentent `Conversable`** (`conversations`, `conversationParticipants`, `acceptsMessages`) ; un
  seul trait `Concerns/HasConversation`, partagé par les quatre sujets, porte ce qui est commun (la relation
  `conversation()` en `morphOne`, le lien de l'app) ; chaque modèle écrit lui-même ses participants, `acceptsMessages()`
  et ses étapes. Pas de trait par sujet ; si les étapes d'une demande alourdissent `Booking`, elles
  vont dans une classe (`BookingSteps`), pas dans un trait.
- **Deux services concrets** : `ConversationService::for(Conversable $subject)` (créer ou retrouver par
  (`subject_type`, `subject_id`), `createOrFirst` ; ajouter les participants sans écraser leur lecture) et `MessageService::send()` (un
  message, `last_message_at`, `unread_count + 1` atomique pour les autres, l'auteur lu ; l'alerte `MessageReceived`
  après la transaction) et `markRead()`.
- **Pas de morph map** (changé à l'étape 1, décision 2026-12-08-conversations-sans-morph-map) : `subject_type` garde la
  classe du sujet, comme les médias et les abonnements, qui stockent déjà `Modules\Offer\Models\Offer` ; un morph map
  global (même sans `enforce`) changerait `getMorphClass()` d'`Offer` et de `Partner` et casserait ces lignes. Les
  alias pour tout le projet restent une tâche à part.
- **Interface** (ajustée à l'étape 1) : `Conversable::conversations()`, `conversationParticipants(string $topic)`,
  `acceptsMessages(string $topic)` ; plus de `conversationSteps()`, les étapes étant enregistrées (amendement A) ; le
  `topic` est donné à chaque appel, un partenaire ayant deux conversations.
- **« Messages »** (nouvel onglet en bas, icône des bulles, badge = somme des `unread_count`) : une carte par
  conversation du lecteur, la plus active en tête (`last_message_at`), avec son sujet, son dernier message ou sa
  dernière étape et ses non lues ; elle ouvre `/conversations/[uuid]`. Requête : `conversation_participants (user_id)`
  joint à `conversations`, sans `notifications`.
- **« Notifications »** : les alertes seules (lignes de `notifications`), la plus récente en tête ; une alerte ouvre
  `/notifications/[id]`. Plus aucune carte de conversation, plus aucune ligne par message.
- **Ce qui écrit où** :
  - un message : une ligne dans `conversation_messages`, `unread_count + 1`, e-mail et/ou SMS (`MessageReceived` sans
    le canal `database`) ; rien dans `notifications` ;
  - une étape (« Demande acceptée », « Partenaire validé »…) : une ligne `event` dans la conversation, une alerte dans
    `notifications` pour son destinataire, e-mail et/ou SMS ;
  - une alerte sans conversation (« Laissez votre avis », rappels, invitation d'un partenaire) : une ligne dans
    `notifications`, e-mail et/ou SMS.
- La page d'une discussion garde sa forme servie (en-tête, encadrés, étapes, messages, « Écrire ») ; l'icône
  « Discussion » de la page d'une demande ouvre la conversation.
- **Modification de l'app**, accordée : l'onglet « Messages », son badge, l'écran `/conversations/[uuid]`.

## Découpage

1. **Schéma et modèles** : migrations des trois tables, modèles `Conversation`, `ConversationMessage` (table `conversation_messages`, préfixée comme `conversation_participants`), pivot ;
   interface `Conversable` et trait ; usines de test.
2. **Services** : `ConversationService`, `MessageService`, `ConversationPolicy` (lire : participant ; écrire :
   participant et `acceptsMessages()`), notification `MessageReceived` (sans `database`).
3. **Sujets** : `Booking`, `OfferMessage` (nouveau, table `offer_messages`), `Partner`, `UserSubscription`
   implémentent `Conversable`, étapes
   déduites comprises ; la demande crée sa conversation avec elle, son message de demande en premier message ; les
   autres au premier message.
4. **Envoi** (fait le 2026-12-08, en double écriture : les anciennes notifications sont encore écrites et préviennent,
   `MessageService::send(..., alert: false)` jusqu'à l'étape 5 ; non lues seulement pour les destinataires d'aujourd'hui,
   paramètre `$recipients` ; `partner:reset` vide les conversations `validation` ; le passage d'un partenaire en
   validation (`pending`) n'est pas une étape à part : il vient d'une action depuis l'app, enregistrée comme
   `submitted_created` / `submitted_updated`, comme les notifications d'aujourd'hui) : les contrôleurs d'envoi (demande, offre, partenaire, abonnement) passent par `MessageService` ; les
   notifications d'étapes gardent `database` et pointent la conversation.
5. **Lecture** : la page d'une conversation servie depuis la conversation (messages et étapes intercalés, lue, coches
   « lu » depuis `last_read_at` de l'autre) ; la liste de l'onglet « Messages » (et ses filtres par sujet : demandes,
   messages sur une offre, abonnements, validation) ; l'onglet « Notifications » réduit aux alertes ; les cartes « Mes
   réservations » et « Demandes reçues » (dernier message, non lues) depuis `conversations` et `unread_count` ; app :
   l'onglet « Messages », son badge, l'écran `/conversations/[uuid]`.
6. **Remise à zéro** (remplace la reprise de l'existant, décision 2026-12-08-conversations-remises-a-zero) :
   `conversations:reset` supprime les conversations et les anciennes notifications de message, puis recrée les
   demandes de démonstration, les conversations de validation et les étapes des abonnements existants. ~~Reprise de
   l'existant par une migration de données.~~
7. **Nettoyage** (fait le 2026-12-08, décision 2026-12-08-conversations-nettoyage) : `notification:prune` efface les
   alertes lues depuis 30 jours (et toutes celles de plus de 90 jours) ; `booking:prune-threads`, ses deux délais et
   `bookings.thread_pruned_at` sont retirés (une conversation vit tant que son sujet existe) ;
   `conversations:recount [--dry-run]` recalcule les non lues, d'après `conversation_messages.recipients`.
8. **Démo, tests, décisions, bilan** (fait le 2026-12-09) : messages de démonstration sur une offre, tests de
   concurrence, pages de 50 et « Mes offres » (décision 2026-12-09-conversation-par-pages-et-mes-offres), correctifs de la
   vérification finale.

## Critères de succès (état observable)

- Envoyer un message dans une demande, sur une offre, à un partenaire ou pour un abonnement l'ajoute à sa conversation
  (une ligne dans `conversation_messages`, aucune dans `notifications`) et alerte les autres participants selon leurs canaux.
- Une page de discussion montre, dans l'ordre, les étapes déduites et les messages, comme aujourd'hui ; l'ouvrir remet
  ses non lues à zéro ; les coches « lu » sont justes.
- Un message n'écrit aucune ligne dans `notifications` ; l'onglet « Notifications » ne montre que des alertes ;
  l'onglet « Messages » montre une carte par conversation du lecteur, la plus active en tête.
- Les non lues d'une carte, le badge de l'onglet « Messages » et celui de « Notifications » sont justes après envois simultanés (test
  de concurrence) et se recalculent par `conversations:recount`.
- Supprimer toutes les lignes de `notifications` ne fait perdre aucun message ni aucune étape.
- ~~Après la reprise, chaque fil existant a sa conversation avec tous ses messages, une fois chacun, dans l'ordre ; chaque
  ancien `thread` correspond à un seul (`subject_type`, `subject_id`).~~ Remplacé par : `conversations:reset` laisse une conversation à chaque demande de démonstration semée avec ses étapes, chaque
  partenaire qui a des comptes et chaque cible d'abonnement, sans ancienne notification de message.
- Deux premiers messages simultanés sur un même sujet ne créent qu'une conversation (test de concurrence).
- Les listes et la page d'une discussion ne lisent plus `notifications.data` pour retrouver un fil ; ouvrir une
  conversation lit une page de messages par l'index, quel que soit le nombre total de messages.
- Écrire dans une demande close est refusé par la politique quand `acceptsMessages()` est faux.
- L'app mobile ouvre une discussion par `/conversations/[uuid]` ; aucun autre changement de l'app que ceux listés et
  acceptés au cours du chantier.
- Toute la suite de tests web et app passe ; vérifié sur MariaDB (migration aller et retour ; remise à zéro).

## Questions tranchées (2026-12-08)

1. **Écrire dans une demande close** : plus d'« Écrire » dès qu'elle est refusée, annulée, expirée ou terminée
   (`Booking::acceptsMessages()`).
2. **Conservation des conversations** : tant que leur sujet existe.
3. **Durée de vie des alertes** : les notifications lues depuis 30 jours sont supprimées.
4. **Onglets** : ~~option A, une carte par conversation dans « Notifications »~~ remplacé le 2026-12-08 par deux
   onglets, « Messages » (les conversations) et « Notifications » (les alertes) — modification de l'app accordée.
5. **Dépendances** : aucune.

## Amendements après l'audit (validés par l'humain le 2026-12-08 : B, C, puis « Oui, valide A, D et E »)

Audit : `.ia/runs/2026-12-08-conversations/01-auditor-fils.md` (fils de 93 notifications locales en 58 fils).

- **A. Les étapes enregistrées une fois** : `conversation_messages` reçoit `type` (`message` | `event`), `event` et
  `data` (JSON) ; une étape porte son message dans `body`, comme un message (« Acceptée » et « À bientôt ! », « Refusée »
  et sa raison, « Annulée » et son mot), `body` devient nullable ;
  `data` garde les détails de l'étape tels qu'ils étaient à son moment, en valeurs brutes, écrits dans la langue du
  lecteur à l'affichage (ex. `updated` : les champs changés, avant et après) — gardé par l'humain le 2026-12-08
  (« garde data »), même si l'affichage d'aujourd'hui (une seule « Demande modifiée », réécrite) n'en a pas besoin ; une étape (« Acceptée », « Modifiée », un statut de partenaire) devient une ligne par conversation, pas
  une par destinataire. Remplace « les étapes ne sont pas stockées » : chaque « Modifiée » et l'historique d'un
  partenaire (lu par `PartnerNotifierService::author()`) ne se déduisent pas du modèle ; un abonnement gratuit validé
  sans notification ferait apparaître une étape qui n'existe pas aujourd'hui.
- **B. Une colonne `topic`** sur `conversations` (`booking`, `offer_message`, `subscription`, `validation`), unique
  (`topic`, `subject_type`, `subject_id`) : un fil d'abonnement regroupe tous les abonnements d'une offre ou d'un
  partenaire (`subscription:{offer|partner}:{cible}`) ; son sujet est la cible, et un partenaire a alors deux
  conversations : `validation` (son fil : statuts, échanges sur sa validation ; nom choisi par l'humain le 2026-12-08)
  et `subscription`. **Retenu** par l'humain le 2026-12-08 : « une discussion pour tous les
  abonnements » (pas une par abonnement) ; les participants côté membre viennent des `user_id` des abonnements de la
  cible, côté administration de `processed_by`.
- **C. Un `uuid` sur `conversations` et un écran `/conversations/[uuid]` dans l'app** — **retenu** par l'humain le
  2026-12-08 (« je souhaite /conversations/[uuid] ») : le serveur sert la page d'une conversation à
  `GET /api/v1/conversations/{uuid}` (et ses envois à `POST …/{uuid}/messages`) ; tous les liens qui ouvraient une
  discussion par `/notifications/{uuid}` (7 endroits : icône « Discussion », cartes de l'onglet « Notifications », des
  listes et leurs compteurs, « Envoyer un message », e-mails et SMS) servent `/conversations/{uuid}`. L'app reçoit cet
  écran, qui reprend le rendu de la page d'une notification (en-tête, encadrés, étapes, messages, « Écrire ») ;
  `/notifications/[id]` reste pour une alerte seule. **Modification de l'app**, accordée ; l'app n'étant pas déployée,
  aucune compatibilité avec les anciens liens.
- **D. Des non lues pour ceux qui sont notifiés aujourd'hui seulement** (l'auteur choisi par `PartnerNotifierService`,
  pas tous les membres d'un partenaire ni tous les administrateurs).
- **E. Au découpage** : réécrire `OfferPolicy::message`, `MemberVisibility::wrote` et `PartnerNotifierService`, qui
  lisent les notifications ; le back-office des abonnements (`SubscriptionMessages`, `UserSubscriptionTable`) ;
  `booking:reset` et `partner:reset` vident aussi les nouvelles tables ; `BookingPolicy::message` vérifie
  `acceptsMessages()` ; `MessageReceived` part par e-mail et SMS (pas de canal push) ; « Terminée » reste une pastille,
  pas une étape ; le fil d'un partenaire : clé `partner:group:{id}`, l'invitation reste une alerte.

## Risques

- ~~La reprise touche toutes les discussions existantes : elle se joue d'abord sur une copie de la base, se vérifie par
  comptage (messages avant, messages après), et garde un retour arrière.~~ Sans objet : pas de reprise (décision 2026-12-08-conversations-remises-a-zero).
- L'onglet « Notifications » et ses filtres reposent aujourd'hui sur `notifications` (et l'onglet « Messages » est à
  créer) : c'est la partie la plus large à
  réécrire.

## Ce que j'ai décidé seul

- Le badge de l'onglet « Messages » est un point (comme la cloche), pas la somme des non lues ; l'API sert la somme
  (`/conversations/unread-count`).
- L'onglet « Notifications » garde une carte par fil d'alertes ; la carte ouvre la conversation de son sujet
  (`open_link`).
- La page d'une conversation réutilise, pour sa transition, les écouteurs des anciens fils, par une notification non
  enregistrée portant l'ancienne clé du fil (`Conversable::conversationThread`).
- Une demande sans conversation (les séjours semés pour les avis) montre « Aucun message dans cette demande. ».
- Les réglages « Conservation du fil… » et `bookings.thread_pruned_at` sont retirés plutôt que laissés morts.
- `conversations:recount` compare à la seconde : un message d'un autre écrit dans la même seconde que la dernière
  lecture compte comme lu.
- Le compteur de « Mes offres » compte des conversations sous le libellé « notification(s) non lue(s) », comme les
  cartes des demandes ; le point de la cloche de « Mes offres » reste sur les alertes.
- Les étapes sans auteur d'une conversation de validation (statut, ajout ou modification par l'équipe) s'affichent
  « Administrateur ».

## Ce qui a été fait

- Web : `46e19d65` (étapes 1-2), `aa687c85` (3-5), `7cb34213` (6, remise à zéro), `417eb7f7` (7, nettoyage),
  `9cd7e522` (8). App : `19b6036` (onglet « Messages », `/conversations/[uuid]`), `dd653ce` (messages précédents).
- Vérifications indépendantes : GO à chaque étape ; vérification finale NO-GO (lecture de tous les messages,
  « Administrateur », états lus dans des alertes, « Mes offres », code mort), corrigé, puis GO.
- Suites : web 1250 tests, app 669 ; MariaDB : 33 `booking`, 11 `validation`, 8 `subscription`, 2 `offer_message`,
  `conversations:recount --dry-run` : 0 compteur faux sur 119 ; la page lit par l'index (EXPLAIN).

## Ce que je n'ai pas vérifié

- Une vraie concurrence (deux requêtes parallèles sur MariaDB) : les tests simulent l'entrelacement dans un processus.
- Le rendu de l'app sur appareil, dont le chargement des messages précédents sans saut (`maintainVisibleContentPosition`).
- Une conversation de plus de 50 messages sur MariaDB (la pagination n'est éprouvée en volume que sous SQLite).
- L'envoi réel d'e-mails et de SMS (`SmsSender` écrit au journal) ; les relances d'une alerte échouée.
- Trois tests (`AvatarApiTest`, `AccountDeletionApiTest`, `DemoSeederTest`) ont échoué deux fois pendant la vérification
  finale, des photos de démonstration apparaissant sur le disque factice, puis sont passés : cause non établie
  (écrivain concurrent probable : le worker ou une autre session).

## Ce qui reste en suspens

- ~~Relances espacées de l'alerte `MessageReceived`~~ : fait le 2026-12-09 (décision 2026-12-09-alerte-message-relances).
  Les alertes d'étapes gardent le réglage du worker.
- Le compteur « réservations en attente » de « Mes offres » ouvre encore les notifications filtrées.
- Retirer la transition (la notification non enregistrée et l'ancienne clé de fil) en faisant lire les en-têtes et
  lignes directement depuis le sujet.
- Le volume des conversations n'est plus borné par la clôture des demandes : à revoir s'il pèse.

