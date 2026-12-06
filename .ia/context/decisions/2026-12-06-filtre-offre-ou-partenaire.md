# `2026-12-06` — Notifications : d'abord « Offre » ou « Partenaire », puis les types de ce sujet

Remplace (en partie) : 2026-12-04-filtre-type-abonnement.md (un seul type « Abonnement » pour tous)

- **Type** : décision
- **Question posée** : « on ne voit pas la différence au niveau des cards entre type d'abonnement » → « faire un premier filtre (Offre ou partenaire) ; le filtre type si partenaire (validation et abonnement) ; le filtre type si offre (réservation, message et abonnement) » ; question posée sur les invitations et arrivées de membres : « Un type « Membres » ».
- **Ce qui est retenu** :
  - Filtres de la liste des notifications : « Concerne » (`subject` : Offre, Partenaire, ceux présents dans ses notifications), puis « Type », qui n'apparaît qu'une fois le sujet choisi et ne propose que ses types, puis « Statut » comme avant.
  - Offre : Réservation (`booking`), Message (`offer_message`), Abonnement (`offer_subscription`, fil `subscription:offer:`).
  - Partenaire : Validation (`partner`, ses statuts), Abonnement (`partner_subscription`, fil `subscription:partner:`), Membres (`partner_members` : invitations reçues, arrivées).
  - Statuts d'abonnement par sujet : `offer_subscription_pending`… et `partner_subscription_pending`…
  - Vue restreinte (« Mes offres », page d'une offre) : pas de « Concerne », types de l'offre seulement (`offer_subscription` au lieu de `subscription`).
  - Sous le titre de la page d'une notification de partenaire, le type reste « Partenaire » (`page_label`).
  - Les cartes d'abonnement disent « Abonnement · Offre » ou « Abonnement · Partenaire » (décision 2026-12-06-carte-abonnement-type, même chantier) ; titres déjà enregistrés mis à jour par migration.
- **Mécanique** : contrat `NotificationFilter::subjects()`, entrées de `types()` avec `subject`, `threads` (préfixes de fil), `page_label` ; `NotificationFilters` (champ `subject`, type dépendant, `whereTypes`). Les liens servis vers une liste filtrée (compteurs des cartes de « Mes offres ») portent `subject`.
- **Motif** : demande de l'humain ; un abonnement de partenaire et un d'offre se distinguent par le sujet, sans être en double.
- **Portée** : servi ; les champs dépendants existent dans l'app (`depends_on`, `visible_when`) : aucune version de l'app. Un filtre de type enregistré dans l'app sans sujet n'est plus appliqué à la prochaine validation des filtres. Migration `2026_12_15_130000_retitle_subscription_notifications` (titres) à passer en production. Vérifié sur MariaDB.
- **Corollaires** : `NotificationFiltersTest::test_first_the_subject_then_its_types_each_subscription_under_its_subject` ; tests mis à jour : `BookingApiTest`, `NotificationFiltersTest`, `PartnerInvitationTest`, `PartnerNotificationFilterTest`, `SubscriptionTest`.
- **Tranché par** : humain, 2026-12-06
