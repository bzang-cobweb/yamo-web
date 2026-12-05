# Tâche 01 — Audit : invitations de membres d'un partenaire

STATUT : TERMINÉ (lecture seule, rien commité, comme demandé)
Spec : `.ia/memory/spec_partner_members.json` (JSON validé)

## 1. Membres
- Table pivot `partner_user` : id, partner_id et user_id (FK cascade), `is_admin` (bool, faux par défaut), timestamps, unique(partner_id, user_id). Source : `Modules/Partner/database/migrations/2026_11_24_100000_create_partner_user_table.php:15-23`.
- `Partner::users()` : `Partner.php:130-133` (withPivot is_admin). **Pas de `User::partners()`.**
- **Il n'existe pas de rôle `partner_user`.** RoleEnum = super_admin, member, admin (`Modules/Auth/app/Enums/RoleEnum.php`). Être membre, c'est avoir une ligne dans le pivot. Aucun assignRole lié aux partenaires.
- Méthodes du modèle : `hasAdmin` (l.165), `isAdministeredBy` (l.177 ; vrai pour **tout** rattaché, malgré son nom), `groupKeysOf` (l.147, tout membre), `subscriptionKeysOf` (l.272, admins seulement).
- PartnerService : `propose` fait l'attach du créateur en admin à la l.127. `setAdmin` l.194-203 et `removeMember` l.209-218 : 404 si le compte n'est pas rattaché, ValidationException sur soi-même.
- PartnerPolicy : `manageMembers` l.92 → `admin()` l.137 (404 pour un étranger, 403 pour un rattaché non admin). `message` l.122 et `space` l.131 → `attached()` l.147 (pays courant puis rattachement, sinon 404). `before` l.28 : hors Filament, view/update/delete/space ne passent pas par le court-circuit super admin. manageMembers et message, eux, y passent.
- Routes `Modules/Partner/routes/api.php:32,34` : PATCH et DELETE `v1/partners/{partner}/members/{user}`, `can:manageMembers`, throttle 30,1, réponse 204.
- PartnerMembersListing (`partner.members`) : `Field::hidden('partner')` l.62. L'accès passe par Gate `space` (l.145), sinon `1 = 0`. La requête est `User::query()` + join du pivot (l.80-99). Chaque carte ouvre `partner.member` en panneau (l.123). Pas de `headerActionsFor`.
- PartnerMemberForm : record `P.U`, téléphone et e-mail masqués en lecture seule (l.72-87). Les actions sont un `FormAction::button` RELOAD et un `link->confirm()->destructive()` (l.151-160).
- PartnerSpaceMenu : lien « Membres » l.77-78 (`list` + `filter`) ; « Validation » l.80-88 passe par `visibleTo()`.
- UsersRelationManager : AttachAction avec bascule is_admin, puis `startThread` (l.43-52) ; toggleAdmin l.56-59 ; Detach l.60 ; droit = `can('update')`.

## 2. Notifications et fils
- **Visibilité** (`NotificationThreads::whereVisible`, l.112-125) : un compte voit une notification s'il en est le destinataire (notifiable), s'il en est l'auteur (user_id), ou si son `thread` fait partie des fils de ses groupes. Ces fils viennent de `groupKeysOf` (Partner.php:147), donc uniquement des partenaires dont il est dans le pivot.
  - Une notification adressée à un compte non membre, même avec `thread = partner:group:X`, **lui est visible** (il en est le destinataire).
  - Les **autres** notifications de ce fil ne lui sont pas visibles, sauf celles dont il est destinataire ou auteur. Le fil vu par lui (`steps()` l.220-228) applique la même règle. `show` répond 404 hors visibilité (NotificationController.php:77). Le test `PartnerThreadTest.php:209-210` vérifie déjà qu'un étranger a une liste vide et un 404.
  - Dès l'attach dans le pivot (acceptation), il voit **tout l'historique** du fil. Le cache de `groupThreadsOf` vaut pour une requête HTTP.
- Canal database (`DatabaseChannel.php:22-30`) : il remplit user_id, thread et read_at à partir des contrats.
- PartnerNotification : classe abstraite, ShouldQueue + afterCommit. `via` l.87-96 renvoie **[] si le destinataire n'est pas un User** ; sinon `database` (si inTab) + `notificationChannels()`. Données (l.101-114) : title, body, action, partner_id, partner_status, link, link_label, text_links, links. Sous-classes : une par statut (PartnerStatusEnum.php:73-81). `toMail` / `toSms` existent.
- PartnerNotifierService : `send` l.148 (destinataire dans l'onglet, admins par mail/SMS) ; `notifyRecipient` l.161 ; il n'a pas de méthode `groupThread` (c'est `Partner::groupThread()`, HasNotifiableGroup.php:21).
- PartnerNotificationFilter : `types()` l.37-40 ne liste que les classes de statut ; PartnerMessageReceived n'y figure pas. `forReader` l.93, `title` l.66.
- AddPartnerToNotificationThread (branché dans EventServiceProvider.php:30) :
  - « Écrire » seulement si Gate `message` (l.44) ;
  - menu réduit à `info`, renommé `partner` (l.51-54) ;
  - **heading (nom + /partners/{id}) et type_label « · Validation » pour tout lecteur** (l.64-71) ;
  - boxes (statut) seulement pour un rattaché (l.74).
- Accepter / Refuser existe déjà pour une réservation : `BookingThreadDetailsService.php:139-143` pose `link` + `secondary_link` vers les formulaires servis `offer.booking.accept` et `offer.booking.refuse`. `BookingAcceptForm` : forRecord + Gate l.35-42, champ hidden `answer`, Submission vers `api.v1.bookings.answer` en BACK.

## 3. Inscription
- RegisterForm (`auth.register`) : `?channel=` (sms vaut phone) est lu l.30-41.
- RegisterService::register l.50-100 : transaction (l.72-97). Seul l'identifiant prouvé par le code est marqué vérifié (l.88-89).
- **Aucun événement à la création d'un compte** (pas de `Registered`, et `User::booted` n'écoute que `deleting`). Branchement possible juste après `Challenges::persist` (l.97). Le contact vérifié est `$verified->destination`.
- Un contact peut aussi devenir vérifié plus tard, en dehors de l'inscription : LoginService.php:124-131, ContactVerificationService::complete, PhoneChangeService.php:179, EmailChangeService.php:66.
- `Identifiers::resolve` (l.25-49) : un téléphone n'identifie un compte que s'il est vérifié ; un e-mail l'identifie sans condition.

## 4. Envoi hors compte
- Aucun `Notification::route` ni `AnonymousNotifiable` dans le projet. Les envois existants passent par `Mail::to($dest)` (VerificationCodeService.php:155) et `SmsSender::send` (l.157), lié à LogSmsSender (AuthServiceProvider.php:65).
- SmsChannel lit `routeNotificationFor('sms')`.
- Masks : `email` l.17 (« j•••@domaine »), `phone` l.35 (« +41 ••• 67 »).
- PhoneNumbers : `toE164` (lève une exception si le numéro est invalide), `fromInternational`. Champ e-mail/téléphone réutilisable : `HasIdentifierField::identifierFields()`.

## 5. Patterns
- Filtre caché + `1 = 0` : SubscriptionHistoryListing.php:75-78 et 124-133.
- Barre du haut : `headerActionsFor` (MyPartnerListing.php:95-104) via `Listing::headerAction` (packages/form/src/Support/Listing.php:417).
- Actions de carte : `ListItem::action` / `tap` (ListItem.php:406, 420).
- Formulaire à un champ avec message : PartnerMessageForm (Submission BACK + message, contrôleur 204).
- FormAction : `confirm` l.138, `destructive` l.148.

## 6. Tests
- Base : AuthFilamentTestCase, avec les helpers privés `member()`, `api()` (token + X-Country CM) et `partner($admins, $members)`. Exemple : PartnerMessageTest.php:33-67.
- Tests pertinents : MyPartnerApiTest:55-117, PartnerSpaceApiTest:188-277, PartnerThreadTest:117-211 et 234, NotificationApiTest (helper `notify()` l.27). phpunit fixe la file en `sync`.

## Branchements recommandés (à décider par la session principale)
- Une nouvelle classe de notification (en dehors de PartnerNotification, dont le `via` exclut tout ce qui n'est pas un User), adressée à l'invité, avec `thread = partner:group:X`. Elle est visible de lui sans rien changer à `NotificationThreads`.
- Accepter / Refuser : sur le modèle du booking, poser `link` / `secondary_link` dans AddPartnerToNotificationThread selon le type et le lecteur, vers des formulaires servis.
- Rattachement des invitations en attente : dans RegisterService après la l.97, et (si on rattache à tout contact vérifié) aux autres points de vérification listés en §3.
- Ajouter la classe à `PartnerNotificationFilter::types()` si l'on veut le libellé et le filtre de type.

## Risques
1. **Fuite par le listener** : pour un non-membre, `heading` et `type_label` sont servis quel que soit le lecteur (l.64-71). Le `menu` « partner » ouvre la fiche, qui renverra 404 si le partenaire n'est pas visible. Rien de tout cela n'expose les autres messages, mais il faut le borner explicitement pour l'invité.
2. **Effets de bord dans le fil de groupe** :
   - `author()` (PartnerNotifierService.php:177) retient la dernière notification du fil qui a un user_id : une invitation portant l'id de l'admin deviendrait « l'auteur » ;
   - `startThread` (l.125) considère le fil comme ouvert dès qu'une notification existe ;
   - `markRequestsRead` (l.52-58) marquerait l'invitation lue chez l'acteur ;
   - les admins verraient l'invitation dans le fil (attendu ?).
3. **Après acceptation**, tout l'historique du fil devient visible (règle de groupe). C'est voulu, mais à tester.
4. Le **refus**, l'annulation ou l'expiration laissent la notification visible chez l'invité tant qu'il en est le destinataire. Il faut prévoir l'état servi (pastille, plus de boutons).
5. **PartnerMembersListing est bâtie sur `User::query()`** : afficher des invitations en attente dans la même liste demande une autre source ou une liste dédiée.
6. **Fuite d'existence** : `Identifiers::resolve` reconnaît un compte par e-mail même non vérifié, et par téléphone seulement s'il est vérifié. La réponse doit rester identique dans tous les cas, y compris pour les erreurs de validation (format du téléphone : `toE164` lève une exception).
7. **Pas d'envoi à un contact sans compte via Notification** dans le projet : il faut un mail ou SMS direct (comme VerificationCodeService) ou un premier usage d'`AnonymousNotifiable`, à valider.

## Ce que l'audit ne couvre pas
- BookingRefuseForm, UserPhoneService, ContactVerificationService (en entier), le reste de NotificationFilters, les migrations de `notifications`, ni le côté app mobile (panneau `partner`, `secondary_link`).
- Le comportement d'AnonymousNotifiable avec SmsChannel (déduit de Laravel, non vérifié).
- La file en production.
- Skill `bza-laravel:audit-laravel` non appliqué : profondeur réduite.
