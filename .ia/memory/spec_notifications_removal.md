# Cartographie : retrait de la table `notifications` (canal `database`) et de l'onglet « Notifications »

Audit en lecture seule, 2026-12-09, état du disque (arbre de travail, modifications non commitées comprises).
Périmètre : web `Modules/*`, `app/`, `database/`, `packages/form` (sans `vendor`, sans `packages/media-manager`) ;
app `mobile/src`. Chemins web relatifs à `web/`, chemins app relatifs à `mobile/src/`.

Légende de la colonne « conv. » : **oui** = le même événement écrit déjà une ligne `event` (ou `message`) dans
`conversation_messages` ; **non** = aucune trace en conversation.

---

## 1. Classes de notification qui écrivent en base (`database` dans `via()`)

### 1a. Envoyées aujourd'hui

| Classe (via) | Événement / envoi | Destinataire(s) en base | conv. | Autres canaux |
|---|---|---|---|---|
| `Modules/Offer/app/Notifications/BookingNotification.php:160-169` (abstraite ; filles `BookingRequestReceived/Updated/Accepted/Refused/Cancelled`, 16 lignes chacune) | `BookingNotifierService.php:17-41`, appelé par les écouteurs `NotifyOwnerOfBookingRequest` (BookingRequested, BookingUpdated), `NotifyGuestOfBookingAnswer` (BookingAnswered), `NotifyOwnerOfBookingCancellation` (BookingCancelled) — `Offer/app/Providers/EventServiceProvider.php:29-32` | l'autre partie : propriétaire (demande, modification, annulation), membre (acceptée/refusée). `$inTab=false` (modification réécrite sur place) : pas de `database`. `viaConnections` : `database => sync` (`:152-155`). `HasNotificationThread` (`booking:{id}`), `HasNotificationUser` (qui agit) | **oui** : `BookingService::step()` `:305-312` → events `requested` (`:86`), `updated` (`:133`), `accepted`/`refused` (`:270`), `cancelled` (`:295`) | `notificationChannels()` (groupe `account_activity`) : mail, SMS |
| `Offer/app/Notifications/BookingReminder.php:33-36` | `booking:remind` (`Offer/app/Console/RemindBookingsCommand.php:35-36`), la veille d'une demande acceptée | membre (lien « Mes réservations ») et hôte (`host: true`, lien calendrier `/offers/{id}/calendar?day=`) | **non** | mail, SMS (`account_activity`) |
| `Offer/app/Notifications/BookingReviewInvitation.php:33-36` | `booking:invite-reviews` (`InviteReviewsCommand.php:48`) ; « Inviter à donner un avis » (`BookingController::inviteReview` `:94-102`, avec le mot facultatif du propriétaire `message`) ; `DemoSeeder.php:295` | membre | **non** | mail, SMS |
| `Offer/app/Notifications/GuestReviewInvitation.php:32-35` | `booking:invite-reviews` (`InviteReviewsCommand.php:52`) ; `DemoSeeder.php:298`. `HasNotificationUser` = le membre | propriétaire | **non** | mail, SMS |
| `Partner/app/Notifications/PartnerNotification.php:93-102` (abstraite ; filles `PartnerPending/AwaitingPayment/Published/Rejected`, 14 lignes) | `PartnerNotifierService.php` : `statusChanged` `:35-45`, `edited` `:72-78`, `submitted` `:86-96` (via `send()` `:200-210` → `notifyRecipient` `:222`) ; `startThread` `:160` (`Notification::sendNow(..., ['database'])`, base seule) appelé par `partner:start-threads`, `partner:reset`, et Filament `UsersRelationManager.php:51` | un seul compte « dans l'onglet » : l'auteur de la dernière demande depuis l'app, ou `Setting::partnerNotifyUser()` ; les administrateurs reçoivent `inTab:false` (mail/SMS seuls). Fil de groupe `partner:group:{id}` lu par tous les membres | **oui** : `PartnerNotifierService::step()` `:186-191` → events `{statut}`, `team_created`, `team_updated`, `submitted_created`, `submitted_updated` | mail, SMS |
| `Partner/app/Notifications/PartnerMemberJoined.php:80-87` | `PartnerNotifierService::memberJoined` `:124-139` | l'administrateur qui a invité (sinon le premier) ; autres administrateurs `inTab:false`. `viaConnections database => sync` (`:74-77`) | **oui** : event `member_joined` (`:133`) | mail, SMS |
| `Partner/app/Notifications/PartnerInvitationReceived.php:54-61` | `PartnerInvitationService::invite` `:68` (compte vérifié existant) et `claimFor` `:96` (contact vérifié plus tard) | l'invité seul ; rangée dans le fil `partner:group:{id}` mais exclue pour les membres (`registerRecipientOnly`, `PartnerServiceProvider.php:58`) | **non** (l'invité n'est pas participant) | mail, SMS |
| `Subscription/app/Notifications/SubscriptionNotification.php:43-50` | `SubscriptionService::notify` `:209-214`, appelé `:92` (requested), `:131` (validated), `:162` (refused) | `ownerRecipient()` (celui qui a pris l'abonnement s'il gère encore, sinon le premier gestionnaire) ; fil de groupe `subscription:{type}:{id}` | **oui** : `recordStep()` `:240-255` → events `requested`, `validated`, `refused` | mail, SMS |

### 1b. Classes mortes (plus instanciées hors tests ; `via()` contient encore `database`)

| Classe | Encore référencée par (statique, données) |
|---|---|
| `Offer/app/Notifications/OfferMessageReceived.php` (`via` `:91-95`) | `OfferMessage::conversationThread` `:63-75` (`thread()`/`replyLink()`, type de la fausse ligne), `OfferNotificationFilter` `:88,163,199,228`, `ResetConversationsCommand.php:36`, migration `2026_12_09_110000_message_card_text_is_the_message.php`, tests |
| `Offer/app/Notifications/BookingMessageReceived.php` (`via` `:51-54`) | `Booking::conversationThread` `:506-512` (type), `BookingThreadDetailsService.php:128` (`writeLink()`), `OfferNotificationFilter` `:86,130,205,228`, `ResetConversationsCommand.php:36` |
| `Subscription/app/Notifications/SubscriptionMessageReceived.php` (`via` `:49-52`) | `HasSubscriptions::subscriptionThread` `:24-35` (type, `writeLink()`), `AddSubscriptionToNotificationThread` `:35,75`, `SubscriptionNotificationFilter` `:47,87,109,148`, `ResetConversationsCommand.php:36`, migration `2026_12_15_130000` |
| `Partner/app/Notifications/PartnerMessageReceived.php` (`via` `:78-90`) | `Partner::conversationThread` `:369-380` (type), `AddPartnerToNotificationThread.php:56` (`writeLink()`), `PartnerNotificationFilter` `:93,148-149`, `PartnerNotifierService.php:63` (exclusion), tests |

Les méthodes statiques `writeLink()` / `replyLink()` / `data()` de ces classes restent utilisées par l'écran d'une conversation : seule leur partie « envoi » est morte.

### 1c. Classes sans `database` (restent telles quelles)
`Conversation/app/Notifications/MessageReceived.php:41-44` (groupe `messages`) ; `Offer/app/Notifications/GuestReviewed.php:30-34` ; `Partner/app/Notifications/PartnerInvitationSent.php:28-31` (route anonyme mail/SMS).

### 1d. Plomberie du canal
- `Notification/app/Channels/DatabaseChannel.php:17-31` (remplit `user_id`, `thread`, `read_at`), lié en `NotificationServiceProvider.php:49`.
- Contrats `HasNotificationThread`, `HasNotificationUser`, `SentAsRead` (`Notification/app/Contracts/`) : implémentés par les classes ci-dessus ; `SentAsRead` n'a plus aucune implémentation trouvée.
- `NotifiableGroup` + `HasNotifiableGroup` : `Partner` (`Partner.php:25-26,145-155`) et `Subscription/app/Support/SubscriptionThreads.php` ; inscrits `PartnerServiceProvider.php:52`, `SubscriptionServiceProvider.php:76`.

---

## 2. Lectures de `notifications`

### 2a. Module Notification (tout repose sur la table)
- `Support/NotificationThreads.php` (283 l.) : `visibleTo` `:132`, `latestOnly` `:168`, `unreadCount` `:186` (`unreadNotifications`), `unreadCard` `:201`, `unreadThreads` `:223`, `markRead` `:236`, `steps` `:256` ; `conversationLinksUsing`/`conversationLink` `:44-53` (lien `open_link` d'une carte vers `/conversations/{uuid}`).
- `Support/NotificationFilters.php` (438 l.) : champs, types, statuts, `apply`, `search`, `typeLabel`, `hasPageText`, `hasPageMenu`.
- `Http/Resources/NotificationResource.php` (433 l.) et `NotificationPageResource.php` (115 l.).
- `Events/NotificationThreadSerializing.php` : déclenché `NotificationResource.php:184-186` et par `ConversationPage` (cf. 2d).
- `Console/PruneNotificationsCommand.php` (`notification:prune`, planifiée `NotificationServiceProvider.php:60-63`) ; `config/config.php` (`retention_days`, `read_retention_days`, `per_page`).
- `Support/ActorData.php` et `Support/StatusBox.php` : **ne lisent pas la table** mais vivent dans le module et servent ailleurs (cf. risques).

### 2b. Filtres des modules (`NotificationFilter`)
- `Offer/app/Notifications/OfferNotificationFilter.php` (467 l.), inscrit `OfferServiceProvider.php:105` ; lit `NotificationThreads::visibleTo` `:400,:415` ; constantes `SUBJECT`, `BOOKING`, `MESSAGE`, `REVIEW`, `MY_OFFERS`, `FOR_OFFER` ; **`bookingThreadPrefix()` et `messageThreadPrefix()` sont aussi utilisés hors notifications** : `Booking::thread()` `Booking.php:79`, `OfferMessage.php:67`, `OfferServiceProvider.php:175-176` (`ConversationThreads::register`), écouteurs.
- `Partner/app/Notifications/PartnerNotificationFilter.php` (239 l.), inscrit `PartnerServiceProvider.php:50` ; `partnerThreadPrefix()` utilisé par `Partner.php:149`, `PartnerServiceProvider.php:55`, `AddPartnerToNotificationThread.php:33`, `ResetPartnersCommand.php:77`.
- `Subscription/app/Notifications/SubscriptionNotificationFilter.php` (206 l.), inscrit `SubscriptionServiceProvider.php:74`.

### 2c. Écouteurs `NotificationThreadSerializing` (en-tête, Info, « Écrire », statut, menu)
Inscrits `Offer/.../EventServiceProvider.php:34`, `Partner/.../EventServiceProvider.php:30`, `Subscription/.../EventServiceProvider.php:19`.

| Écouteur | Rôle | Lit la table ? |
|---|---|---|
| `Offer/app/Listeners/AddBookingToNotificationThread.php` → `Services/BookingThreadDetailsService.php::forThread` (205 l.) | demande (`booking`), titre, `type_label`, en-tête, lignes, contacts, statut, « Écrire » | non (préfixe de fil) ; `BookingThreadDetailsService` sert aussi `BookingSpaceMenu.php:81` |
| `Offer/app/Listeners/AddBookingToReviewNotification.php` | Info d'une invitation d'avis (`review_booking_id`) | lit `notification->data` (type `BookingReviewInvitation`/`GuestReviewInvitation`) — sert uniquement les pages d'alertes |
| `Offer/app/Listeners/AddOfferToMessageThread.php` | en-tête + lignes de l'offre, « Écrire » | non |
| `Offer/app/Listeners/AddOfferToSubscriptionThread.php` | en-tête de l'offre | non |
| `Partner/app/Listeners/AddPartnerToNotificationThread.php` (151 l.) | en-tête, « Écrire », menu `partner`, statut ; page d'une invitation (`:86-120` : « Accepter »/« Refuser ») ; « Administrateur » sur les étapes sans auteur `:126-150` | **oui** : `:140` `DatabaseNotification::query()` (anciennes étapes) ; `:105,:109` lit `notification->data` (invitation) |
| `Partner/app/Listeners/AddPartnerToSubscriptionThread.php` | en-tête du partenaire | non |
| `Subscription/app/Listeners/AddSubscriptionToNotificationThread.php` (102 l.) | Info (lignes, instructions de paiement), « Écrire », statut, « Prolonger » | lit `notification->data['subscription_id']` et `type` |

### 2d. Réutilisation transitoire par la conversation
- `Conversation/app/Http/Resources/ConversationPage.php:84-99` : construit une `DatabaseNotification` **non enregistrée** (`:91`) à partir de `Conversable::conversationThread()` (`Booking.php:506`, `Offer.php:665` → `HasSubscriptions::subscriptionThread`, `OfferMessage.php:63`, `Partner.php:369`) et déclenche `NotificationThreadSerializing` (`:92-94`) ; menu `info` avec `notification::notification.menu.info` (`:90`) ; `ActorData::forNotification` (`:54,:149`).
- `Conversation/app/Providers/ConversationServiceProvider.php:33` : `NotificationThreads::conversationLinksUsing`.
- `Conversation/app/Support/ConversationThreads.php` : fil → conversation ; sert `open_link` des cartes de l'onglet (et la « reprise des fils », d'après son docbloc).

### 2e. Menus d'espace, listes, compteurs
- `Offer/app/Lists/OfferListing.php` : barre de « Mes offres » `sectionTabsFor` `:101-110` (onglet `screen: notifications`, filtre `my_offers`, `dot`) ; `hasUnreadOnMyOffers` `:114-123` (`unreadNotifications()->whereIn('data->offer_id', …)`) ; compteur « N demandes en attente » `:340-351` (lien `/notifications/filtered`, filtres `subject/type/status/offer`).
- `Offer/app/Models/Offer.php:594-597` et `Partner.php:287-290` : `subscriptionNotificationData()` (pour `data.offer_id` / `partner_id` des alertes d'abonnement, et donc pour `my_offers`).
- Déjà basculés sur les conversations (pas de lecture de la table) : `OfferSpaceMenu.php:98-112`, `PartnerSpaceMenu.php:77-86`, `BookingSpaceMenu.php:139-160`, `ExtendAction::threadPage` `:47-52`, `BookingListing.php:139-145`, `ReceivedBookingListing.php:228-234`, `MyPartnerListing.php:148-159` (le nom de liste `'notifications'` passé à `counter()` y reste, sans effet de lecture).
- `Partner/app/Models/PartnerInvitation.php:94-100` `notificationLink()` : `$user->notifications()->where('type', PartnerInvitationReceived)…` → `/notifications/{id}` ; utilisé par `Partner/app/Support/ReceivedInvitationsMenu.php:39-42` (une invitation sans ligne est **sautée**).

### 2f. Écritures/lectures directes hors module
- `Offer/app/Services/BookingService.php:153-184` `replaceRequestStep()` : relit les étapes `received`/`updated` du fil (`data->step`), en supprime, réécrit celle du propriétaire (type, data, `read_at`, `created_at`) ; décide `$rewritten` (→ `inTab`).
- `Partner/app/Services/PartnerNotifierService.php:52-66` `markRequestsRead()` (met `read_at` sur le fil du partenaire, sauf messages) ; `:160-166` `startThread()` (`sendNow` base + `$member->notifications()->…update(read_at)`).

### 2g. Commandes, seeders
- `app/Console/Commands/ResetBookingsCommand.php:44-82` (`booking:reset` : compte et supprime étapes + invitations d'avis).
- `app/Console/Commands/ResetConversationsCommand.php:36,47,56` (`conversations:reset` : supprime les anciennes notifications de message).
- `Partner/app/Console/ResetPartnersCommand.php:41-77` (`partner:reset` : supprime les lignes `thread like 'partner:%'`, puis `startThread(read: true)`).
- `Partner/app/Console/StartPartnerThreadsCommand.php:24` (via `startThread`).
- `database/seeders/DemoSeeder.php:295,298` (invitations d'avis), `:600-609` `readByVisitor()` (update `read_at`), appelé `:448`.
- `Modules/Notification/database/seeders/NotificationDatabaseSeeder.php` (non lu en détail).

### 2h. Back-office Filament
- Aucune ressource ne lit la table. Écrit indirectement : `Partner/.../UsersRelationManager.php:51` (`startThread`). Traduction `notification::notification.administrator` : `Subscription/.../UserSubscriptionTable.php:188`.

### 2i. Politiques
- Aucune politique ne lit `notifications` (recherche dans `Modules/*/app/Policies`).

### 2j. Migrations qui touchent la table (rejouées par chaque `migrate:fresh` / suite de tests)
Création : `Notification/database/migrations/2026_11_29_230000…`, `2026_11_30_110000…` (user_id), `2026_11_30_140000…` (thread).
Données : `Offer/…/2026_11_30_130000`, `2026_11_30_150000`, `2026_11_30_190000`, `2026_11_30_200000` (instancie `BookingNotification::for(...)->toArray()`), `2026_12_05_120000`, `2026_12_09_100000`, `2026_12_09_110000` (`OfferMessageReceived`), `2026_12_17_150000` ; `Partner/…/2026_12_05_100000`, `2026_12_10_110000` (`PartnerStatusEnum::notifications()`) ; `Subscription/…/2026_12_15_130000` (`SubscriptionNotification`, `SubscriptionMessageReceived`). Dernière migration du projet : `2026_12_20_100000`.

### 2k. Textes
- `Notification/lang/{fr,en,de}/notification.php` (filtres, `count`, `pruned`, `administrator`, `menu.info`).
- `Notification/lang/{fr,en,de}/mobile.php` : `tabs.notifications`, `notifications.*` — servis à l'app par `GET /api/v1/messages` (`app/Support/MobileMessages.php`).
- `packages/form/src/Support/DisplayTime.php:83,86,96` lit `notification::mobile.notifications.justNow|minutesAgo|yesterdayAt` (dates de toutes les listes et conversations).
- `Auth/lang/*/mobile.php:36-37` `auth.guest.notifications*` (aussi utilisés par l'onglet Messages, cf. 4).

---

## 3. Routes et contrôleur API du module Notification

`Modules/Notification/routes/api.php:10-16` (`auth:sanctum`, préfixe `v1/notifications`, noms `api.v1.notifications.*`) → `Http/Controllers/Api/NotificationController.php` :

| Route | Méthode | Appelée par (app) |
|---|---|---|
| `GET /v1/notifications` | `index` `:32-63` (liste par fil, filtres, recherche, total, titre, non-lues) | `NotificationService.list` `features/notification/services/NotificationService.ts:16-25` |
| `GET /v1/notifications/unread-count` | `unreadCount` `:68-71` | `NotificationService.unreadCount` `:51-53` (pastille de l'onglet) |
| `POST /v1/notifications/read` | `readAll` `:107-112` | `NotificationService.readAll` `:59-61` |
| `GET /v1/notifications/{uuid}` | `show` `:76-91` | `NotificationService.get` `:36-38` |
| `POST /v1/notifications/{uuid}/read` | `read` `:96-102` | `NotificationService.read` `:55-57` |

Aucune route « filtres » séparée : les champs de filtre sont servis dans `index` (`withFilters`). `routes/web.php` : vide. `tests/Feature/RouteGuardTest.php:35-41` liste ces 5 routes.

---

## 4. App (mobile/src)

### 4a. À retirer avec l'onglet
- `app/(tabs)/notifications.tsx` (onglet ; `GuestTab` pour un visiteur).
- `app/(tabs)/_layout.tsx` : imports `:9-10` (`useUnreadCount`, `NOTIFICATIONS_FILTERS`), requête de pastille `:36-38`, rafraîchissements `:44-59`, `Tabs.Screen name="notifications"` `:144-174` (clic : `clearFilters`).
- `app/notifications/[id].tsx` (page d'une notification), `app/notifications/filtered.tsx` ; déclarations `app/_layout.tsx:125-130` (`notifications/[id]`, `notifications/filtered`).
- `features/notification/screens/NotificationsScreen.tsx` (271 l., exporte `NOTIFICATIONS_FILTERS`).
- `features/notification/components/NotificationType.tsx` ; `utils/preview.ts` (`NOTIFICATION_CARD_MAX`, `truncate` : liste seule ; `plainText`, `truncateSegments` : aussi `NotificationText`).
- `hooks/useNotifications.ts` : `useUnreadCount` `:16-20`, `useMarkRead` `:30-44`, `useNotifications` `:62-93`.
- `services/NotificationService.ts` : `list`, `get`, `unreadCount`, `read`, `readAll`.
- `features/list/components/ListSection.tsx:9,26` : `SECTION_SCREENS.notifications` (onglet de la barre « Mes offres », servi par `OfferListing::sectionTabsFor`).

### 4b. Réutilisé par l'écran d'une conversation (doit rester)
- `app/conversations/[uuid].tsx` → `NotificationDetailScreen` (`source="conversation"`, `:41`). Dans l'écran : `useMarkRead` n'est appelé que pour `source === 'notification'` (`:75-79`).
- Composants : `NotificationConversation.tsx` (bulles, coches, « Toi », « Modifié »), `DetailBoxes.tsx`, `SummaryLines.tsx`, `NotificationText.tsx` (exporte `APP_LINK`, aussi importé par `features/list/hooks/useItemActions.ts:6` et `features/offer/components/SectionAction.tsx:8`).
- Hooks/service : `useNotification` (`:47-55`, branche `conversation`), `useOlderHistory` (`:99-122`), `useConversationUnreadCount` (`:23-27`, pastille « Messages »), `NotificationService.conversation`, `olderHistory`, `conversationUnreadCount`.
- `types.ts` : `AppNotification`, `NotificationStep`, `NotificationActor`, `NotificationHeading`, `NotificationBooking`, `SummaryLine`, `NotificationMenuEntry`, `NotificationBox`, `HistoryMore`, `HistoryPage` (`NotificationPage` : liste seule).
- Textes servis encore lus hors onglet : `notifications.unread` (`_layout.tsx:128` onglet Messages, `ListSection.tsx:85`), `notifications.unreadCount` (`ListItemCard.tsx:170`), `notifications.you/edited/delivery.*` (`NotificationConversation.tsx:44,66,87`), `notifications.detail/actions/open` (`NotificationDetailScreen.tsx:165,177,279`), `auth.guest.notifications*` (`app/(tabs)/messages.tsx`).

### 4c. Liens servis vers ces écrans
- `/notifications/filtered` : `OfferListing.php:345` (compteur des demandes en attente).
- `/notifications/{uuid}` : `PartnerInvitation::notificationLink` → `ReceivedInvitationsMenu` (seul lien serveur restant).
- `screen: 'notifications'` : `OfferListing.php:105`.
- Plus aucun autre lien `/notifications…` servi trouvé côté web ; des tests app gardent d'anciens liens `/notifications/<uuid>` comme données (cf. 8).

---

## 5. Parcours sans équivalent en conversation

| Alerte | Action aujourd'hui depuis la notification | Déjà accessible ailleurs | Écart |
|---|---|---|---|
| `BookingReminder` | bouton `link` : « Mes réservations » (membre) ou calendrier de l'offre au jour J (hôte) ; texte, nom du logement lié | « Mes réservations » (`BookingListing`), page de la demande (`BookingSpaceMenu`), calendrier (`OfferSpaceMenu` « Calendrier ») | aucune action propre ; seule l'information disparaît de l'app (reste mail/SMS) |
| `BookingReviewInvitation` | bouton « Laisser un avis » → `/profile/{OfferReviewForm}?record={booking}` (panneau) ; Info = lignes de la réservation (`AddBookingToReviewNotification`) ; mot du propriétaire en `message` | bloc « Votre avis » de la page de la demande (`BookingSpaceMenu::review` `:266-292`, `reviewForm` `:331-343`, séjour terminé seulement) ; « Mes réservations » | le **mot du propriétaire** (`BookingController::inviteReview`) n'est conservé que dans la ligne `notifications` (et le mail) : `bookings.review_invited_at` seul est enregistré ; invitation d'une **visite** (`_visit`) : `reviewForm` ne propose rien hors séjour (cf. incertitudes) |
| `GuestReviewInvitation` | bouton « Noter le membre » → `/profile/{BookingReviewGuestForm}?record={booking}` | page « Avis » de l'offre (`OfferSpaceMenu.php:113-118`, `ReceivedBookingListing` filtre `REVIEWS`) ; bloc d'avis de la page de la demande | aucun pour l'action |
| `PartnerInvitationReceived` | page `/notifications/{id}` : statut de l'invitation, « Info » (fiche du partenaire si visible), boutons « Accepter » (`/profile/partner.invitation.accept?record=`) et « Refuser » (`…decline`) posés par `AddPartnerToNotificationThread::invitation` `:100-120` | « Invitations en attente » (`MyPartnerListing::topLinkFor` → `ReceivedInvitationsMenu`) — **mais chaque ligne ouvre la page de la notification** et une invitation sans notification est omise (`ReceivedInvitationsMenu.php:39-42`) | **aucun autre chemin pour répondre** : sans la table, il faut une nouvelle cible (les formulaires `PartnerInvitationAnswerForm`/`DeclineForm` existent et s'ouvrent par `/profile/{form}?record=`) |
| `SubscriptionNotification` (requested) | Info : instructions de paiement, référence, durée, « Prolonger » | conversation d'abonnement (même écouteur via `ConversationPage`), page « Abonnement » | couvert tant que l'écouteur reste branché sur la conversation |
| `PartnerNotification`, `PartnerMemberJoined`, étapes de demande | lecture du fil | conversation correspondante (étapes `event`) | couvert ; perte de l'« Administrateur » des anciennes étapes lues en base (`AddPartnerToNotificationThread.php:140`) seulement pour des lignes historiques |
| « Mes offres » : onglet cloche `my_offers` + point | liste filtrée des alertes de ses offres | onglet « Messages » (filtre `offer`), compteurs de conversations | onglet et point à retirer ou remplacer |
| Compteur « N demandes en attente » (`OfferListing.php:340-351`) | ouvre `/notifications/filtered` (demandes en attente de l'offre) | « Calendrier » de la page de l'offre (`OfferSpaceMenu.php:95-96`, même compte en 2e ligne), « Réservations » | cible à remplacer |

---

## 6. Réglages de l'utilisateur

- `Auth/app/Support/NotificationSettings.php` : groupes de canaux `account_activity`, `messages`, `reminders` (parmi `email`, `sms`, `push` — `push` non envoyé) et bascules `offers`, `news`. **Aucun réglage ne porte sur le canal `database`**.
- `User::notificationChannels($group)` `User.php:305-316` : `mail` / `SmsChannel` selon contact vérifié + choix ; `notificationSettings()` `:323-326`.
- Formulaire `Auth/app/Forms/NotificationSettingsForm.php:27-67`, service `NotificationSettingsService.php:18`, menu `ProfileMenuKey::NOTIFICATIONS` (`ProfileMenuKey.php:68,92,150,192,233`) ; colonne `users.notification_settings` (migration `2026_12_08_111000`).
- Utilisation : `MESSAGES` par `MessageReceived` (et les 4 classes mortes) ; toutes les autres alertes utilisent le défaut `account_activity` ; **`reminders` n'est lu par aucun envoi** (`BookingReminder` utilise `account_activity`).
- Indépendant de la table : rien à retirer, sauf libellés éventuels ; c'est le seul aiguillage des alertes restantes.

---

## 7. Décisions remplacées (les plus structurantes)

- `2026-11-19-contrat-centre-notifications` — onglet, canal `database`, conservation (déjà remplacée en partie par `2026-12-08-conversations-nettoyage`).
- `2026-12-08-onglets-messages-notifications` — « Notifications » réduit aux alertes (étapes, invitations d'avis, rappels, invitation d'un partenaire) : contredit frontalement.
- `2026-12-08-conversations-nettoyage` — `notification:prune`, 30/90 jours.
- `2026-12-08-conversations-lecture-et-bascule` — `open_link` des cartes, `ConversationPage` sur les écouteurs de fil (transition).
- `2026-12-08-contrat-conversations` / `specs/2026-12-08-conversations.md:22-24,77-85,129-133,150-152,195-212` — définition de « l'alerte » comme ligne de `notifications`.
- `2026-11-20-suivi-demande`, `2026-11-20-notification-user-id`, `2026-11-20-reponse-dans-son-fil`, `2026-11-24-notifications-fil-de-groupe`, `2026-11-22-detail-marque-tout-le-fil`, `2026-11-24-filtre-non-lues-lecteur` — fils, auteur, lecture.
- `2026-11-20-filtres-notifications`, `2026-12-06-filtre-offre-ou-partenaire`, `2026-12-05-notifications-offre-trois-liens`, `2026-12-02-notifications-espace-proprietaire`, `2026-12-02-pastille-barre-mes-offres`, `2026-11-21-notifications-avec-retour`, `2026-11-20-compteur-vers-notifications` — filtres, « Mes offres ».
- `2026-11-20-notification-generique` — l'événement `NotificationThreadSerializing` (réutilisé par la conversation).
- `2026-12-05-invitations-partenaire`, `2026-12-05-invitations-en-attente-liste` — réponse à l'invitation depuis la page de la notification.
- `2026-11-22-invitation-avis`, `2026-12-07-invitations-avis-sejour`, `2026-12-07-avis-info-reservation`, `2026-12-07-avis-texte-dans-le-detail`, `2026-12-02-rappel-la-veille` — « dans l'onglet ».
- `2026-11-21-demande-modifiee-notification` — réécriture sur place (`replaceRequestStep`).
- Le registre compte 58 fichiers dont le nom contient « notif » (1227 décisions au total).

---

## 8. Taille estimée

**Web, hors tests** (~70 fichiers) :
- module `Notification` entier : ~30 fichiers (dont 3 migrations, 6 fichiers de langue, contrôleur, 2 ressources, 4 supports, 5 contrats, canal, commande, événement, providers, config, routes, vues/assets) ; `ActorData`, `StatusBox`, `DisplayTime`-textes et `notification::mobile` à reloger ;
- Offer ~20 (7 classes de notification + 5 filles, filtre, 4 écouteurs, `BookingService`, `BookingThreadDetailsService`, `OfferListing`, `Booking`, `Offer`, `OfferMessage`, providers ×2) ;
- Partner ~15 (5 classes + 4 filles, filtre, 2 écouteurs, `PartnerNotifierService`, `PartnerInvitation`, `ReceivedInvitationsMenu`, `Partner`, providers ×2, `ResetPartnersCommand`, `PartnerResource`) ;
- Subscription ~8 (2 classes, filtre, écouteur, `SubscriptionThreads`, `HasSubscriptions`, `Subscribable`, provider, `UserSubscriptionTable`) ;
- Conversation 2–4 (`ConversationPage`, provider, `ConversationThreads`, docblocs) ;
- `app/` 2 commandes, `DemoSeeder`, `packages/form` (`DisplayTime`), `Auth/lang` ×3 ;
- 12 migrations de données à neutraliser ou garder (+ 1 migration de suppression datée après `2026_12_20_100000`).

**Web, tests** : 33 fichiers citent la table, les routes ou le module (les plus lourds : `SubscriptionTest`, `NotificationFiltersTest`, `PartnerThreadTest`, `BookingThreadTest`, `NotificationApiTest`, `PartnerInvitationTest`, `ResetBookingsCommandTest`) ; liste complète dans le résumé de la tâche.

**App, hors tests** : ~20 fichiers (5 routes, `_layout` ×2, 2 écrans, 1 hook, 1 service, `types`, 5 composants dont 4 gardés, `preview`, `ListSection`, `ListItemCard`, `useItemActions`, `SectionAction`, `test-messages`).
**App, tests** : 16 fichiers (`features/notification/__tests__` ×6, `ListSection`, `filters`, `ItemLink`, `GuestTabs`, `ProfileListScreen`, `ProfileSubMenuScreen`, `ProfileScreen`, `ProfileFormScreen`, `profile-services`, `formLink`, `OfferCalendarScreen`, `OfferDetailScreen` — certains seulement par des liens ou le nom de filtre `notifications`).

---

## 9. Risques

1. **Invitation à rejoindre un partenaire** : seul chemin de réponse = page de la notification ; `ReceivedInvitationsMenu` saute les invitations sans ligne → invitations inaccessibles si rien ne remplace la cible.
2. **Écran d'une conversation dépendant du module** : `ConversationPage` fabrique une `DatabaseNotification` et déclenche `NotificationThreadSerializing` ; 6 écouteurs + `BookingThreadDetailsService` portent en-tête, Info, « Écrire », statut, menu. Retirer le module casse l'écran tant que ce contrat n'est pas porté côté Conversation.
3. **Constantes de fil** : `booking:`, `offer_message:`, `partner:group:`, `subscription:…` vivent dans les filtres de notifications mais servent `ConversationThreads`, `Booking::thread()`, `Partner::groupThread()` (`HasNotifiableGroup`).
4. **Textes partagés** : `DisplayTime` (dates de toutes les listes) et l'app (`notifications.unread`, `unreadCount`, `you`, `edited`, `delivery.*`, `detail`, `actions`, `open`, `auth.guest.notifications*`) lisent des clés du module Notification ; `ActorData` (`administrator`) sert `PartnerResource`, `ConversationPage`, `UserSubscriptionTable`.
5. **Migrations rejouées** : 12 migrations de données font `DB::table('notifications')` et instancient des classes de notification ; supprimer la table ou les classes sans les neutraliser casse `migrate:fresh` et la suite de tests ; la migration de suppression doit venir après `2026_12_20_100000` (certaines sont datées au-delà d'aujourd'hui : `2026_12_10`, `_15`, `_17`).
6. **Mot du propriétaire dans l'invitation à donner un avis** : perdu côté app (aucun stockage hors `notifications`).
7. **« Modifiée » / réécriture sur place** : `replaceRequestStep` ne fait que la table ; à retirer, le drapeau `rewritten` devient toujours faux (le mail/SMS de modification part déjà dans les deux cas).
8. **App déjà déployable ?** Les liens `/notifications/{uuid}` et `/notifications/filtered` servis par une ancienne version deviendraient morts (mémoire : app non déployée — risque faible).
9. **Tests SQLite vs MariaDB** : compteurs (`unreadCount`, `my_offers`) remplacés éventuellement par des agrégats sur conversations à vérifier sur MariaDB.

---

## Incertitudes / non couvert
- Le corps des trois filtres (`OfferNotificationFilter` 467 l., `PartnerNotificationFilter`, `SubscriptionNotificationFilter`), de `NotificationPageResource`, `NotificationFilters` (au-delà de `:1-100`), `NotificationsScreen.tsx` (au-delà de `:1-60`) et des composants app n'a pas été lu ligne à ligne ; seules leurs dépendances ont été relevées.
- Tests : repérés par motif (33 web, 16 app) sans lecture ; certains n'y figurent que par un nom de liste ou un lien de données.
- `BookingReviewInvitation` pour une visite : la notification gère `_visit` mais `BookingSpaceMenu::reviewForm` ne propose l'avis que pour un séjour ; non vérifié si `canInviteReview` autorise une visite.
- `NotificationDatabaseSeeder`, vues/assets du module Notification, `config/*.php` (correspondances `'database'` = pilotes de file/cache) non lus.
- Comportement de l'app sur une route supprimée (lien `/notifications/...` encore reçu) : non vérifié.

