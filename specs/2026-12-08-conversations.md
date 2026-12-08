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

- **la conversation** (l'historique, à garder) : deux tables à elle, `conversations` et `messages`, plus
  `conversation_participants` ;
- **la notification** (l'alerte, éphémère) : `notifications` ne garde que les alertes qui n'ont pas d'autre place (une
  demande acceptée, une invitation à donner son avis, un événement d'abonnement ou de partenaire) ; un nouveau message
  alerte par push, e-mail ou SMS selon les préférences, **sans ligne** dans `notifications`.

### Structure

```
conversations
  id, subject_type (alias du morph map : booking, offer, partner, subscription), subject_id,
  with_user_id (non signé, défaut 0 : le visiteur d'une conversation sur une offre ; 0 pour les autres sujets),
  last_message_at (nullable), timestamps ;
  unique (subject_type, subject_id, with_user_id)

conversation_participants
  conversation_id → conversations (cascade), user_id → users (cascade), role (member, owner, admin…),
  last_read_at (nullable), unread_count (défaut 0) ; clé primaire (conversation_id, user_id) ; index (user_id)

messages
  id, conversation_id → conversations (cascade), user_id → users (null on delete : « Compte supprimé »), body (text),
  timestamps ; index (conversation_id, created_at, id)
```

- **Les étapes ne sont pas stockées** : « Demande envoyée », « Acceptée », « Refusée », « Annulée », « Modifiée »,
  « Terminée » se déduisent de la demande (`created_at`, `answered_at`, `cancelled_at`, `status`, messages
  d'acceptation, de refus, d'annulation) ; de même pour un abonnement ou un partenaire.
- **L'identité d'une conversation** : son sujet, et pour une offre son visiteur ; l'index unique garantit une seule
  conversation par sujet (et par visiteur), deux premiers messages simultanés compris. `with_user_id` vaut 0, pas
  `NULL`, sans quoi MariaDB laisserait passer deux conversations pour un même sujet ; pour la même raison, pas de clé
  étrangère sur `with_user_id` (le compte supprimé, ses lignes de participant partent, la conversation reste).
- **Les sujets implémentent `Conversable`** (`conversationWith(?User)` : l'id du visiteur pour une offre, 0 sinon ; `conversationParticipants`, `acceptsMessages`,
  `conversationSteps`) ; un seul trait `Concerns/HasConversation`, partagé par les quatre sujets, porte ce qui est
  commun (la relation `conversations()` en `morphMany`, `conversationFor(?User)`, `conversationWith()` à 0 par défaut,
  le lien de l'app) ; chaque modèle écrit lui-même ses participants, `acceptsMessages()` et ses étapes ; l'offre
  redéfinit `conversationWith()`. Pas de trait par sujet ; si les étapes d'une demande alourdissent `Booking`, elles
  vont dans une classe (`BookingSteps`), pas dans un trait.
- **Deux services concrets** : `ConversationService::for(Conversable $subject, ?User $with)` (créer ou retrouver par
  (`subject_type`, `subject_id`, `with_user_id`), `createOrFirst` ; ajouter les participants sans écraser leur lecture) et `MessageService::send()` (un
  message, `last_message_at`, `unread_count + 1` atomique pour les autres, l'auteur lu ; l'alerte `MessageReceived`
  après la transaction) et `markRead()`.
- **Morph map** (`Relation::morphMap`, sans `enforce`) pour les nouvelles tables seulement ; les morphs existants
  (`notifiable_type`, rôles, médias) ne changent pas dans ce chantier.

### Ce que voit l'utilisateur

Presque rien ne change à l'écran : la page d'une discussion garde sa forme servie (en-tête, encadrés, messages,
étapes, « Écrire ») ; l'icône « Discussion » de la page d'une demande ouvre la conversation ; l'onglet
« Notifications » montre comme aujourd'hui une carte par conversation (sujet, dernier message, non lues), lue dans
`conversations` (option A), plus les alertes sans conversation.

## Découpage

1. **Schéma et modèles** : migrations des trois tables, modèles `Conversation`, `Message`, pivot ; morph map ;
   interface `Conversable` et trait ; usines de test.
2. **Services** : `ConversationService`, `MessageService`, `ConversationPolicy` (lire : participant ; écrire :
   participant et `acceptsMessages()`), notification `MessageReceived` (sans `database`).
3. **Sujets** : `Booking`, `Offer` (par visiteur), `Partner`, `UserSubscription` implémentent `Conversable`, étapes
   déduites comprises ; la demande crée sa conversation avec elle, son message de demande en premier message ; les
   autres au premier message.
4. **Envoi** : les contrôleurs d'envoi (demande, offre, partenaire, abonnement) passent par `MessageService` ; les
   notifications d'étapes gardent `database` et pointent la conversation.
5. **Lecture** : la page d'une discussion servie depuis la conversation (messages et étapes intercalés, lus, coches
   « lu » depuis `last_read_at` de l'autre) ; l'onglet « Notifications » et ses filtres, les cartes « Mes
   réservations » et « Demandes reçues » (dernier message, non lues) depuis `conversations` et `unread_count`.
6. **Reprise de l'existant** : une migration de données transforme chaque fil en conversation : `booking:631` →
   (`booking`, 631, 0), `partner:7` → (`partner`, 7, 0), `subscription:3` → (`subscription`, 3, 0), un fil de message sur
   une offre → (`offer`, son offre, son visiteur) ; ses notifications de message en `messages`
   (dédoublonnés entre destinataires), les lectures en `last_read_at` / `unread_count` ; les notifications d'étapes ne
   sont pas reprises.
7. **Nettoyage** : `booking:prune-threads` devient le nettoyage des alertes (`notifications` lues depuis plus de
   N jours) ; commande `conversations:recount` (recalcul des compteurs).
8. **Démo, tests, décisions, bilan.**

## Critères de succès (état observable)

- Envoyer un message dans une demande, sur une offre, à un partenaire ou pour un abonnement l'ajoute à sa conversation
  (une ligne dans `messages`, aucune dans `notifications`) et alerte les autres participants selon leurs canaux.
- Une page de discussion montre, dans l'ordre, les étapes déduites et les messages, comme aujourd'hui ; l'ouvrir remet
  ses non lues à zéro ; les coches « lu » sont justes.
- Les non lues d'une carte, de l'onglet « Notifications » et le badge total sont justes après envois simultanés (test
  de concurrence) et se recalculent par `conversations:recount`.
- Supprimer toutes les lignes de `notifications` ne fait perdre aucun message ni aucune étape.
- Après la reprise, chaque fil existant a sa conversation avec tous ses messages, une fois chacun, dans l'ordre ; chaque
  ancien `thread` correspond à un seul (`subject_type`, `subject_id`, `with_user_id`).
- Deux premiers messages simultanés sur un même sujet ne créent qu'une conversation (test de concurrence).
- Les listes et la page d'une discussion ne lisent plus `notifications.data` pour retrouver un fil ; ouvrir une
  conversation lit une page de messages par l'index, quel que soit le nombre total de messages.
- Écrire dans une demande close est refusé par la politique quand `acceptsMessages()` est faux.
- L'app mobile s'affiche sans changement, ou seulement ceux listés et acceptés au cours du chantier.
- Toute la suite de tests web et app passe ; vérifié sur MariaDB (migration et reprise, aller et retour).

## Questions tranchées (2026-12-08)

1. **Écrire dans une demande close** : plus d'« Écrire » dès qu'elle est refusée, annulée, expirée ou terminée
   (`Booking::acceptsMessages()`).
2. **Conservation des conversations** : tant que leur sujet existe.
3. **Durée de vie des alertes** : les notifications lues depuis 30 jours sont supprimées.
4. **Onglet « Notifications »** : option A, une carte par conversation comme aujourd'hui, sans modification de l'app.
5. **Dépendances** : aucune.

## Risques

- La reprise touche toutes les discussions existantes : elle se joue d'abord sur une copie de la base, se vérifie par
  comptage (messages avant, messages après), et garde un retour arrière.
- L'onglet « Notifications » et ses filtres reposent aujourd'hui sur `notifications` : c'est la partie la plus large à
  réécrire.
