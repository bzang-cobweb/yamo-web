Remplacée en partie par : 2026-12-05-page-offre-reservations-abonnement.md

Remplacée en partie par : 2026-12-05-page-offre-abonnement-comme-partenaire.md

# `2026-12-05` — Page de l'offre : « Réservations », « Messages », « Abonnement » au lieu de « Notifications »

Remplace : 2026-12-05-page-offre-notifications.md ; 2026-12-05-notifications-offre-filtre-fixe.md (en partie : le lien unique)

- **Type** : décision
- **Question posée** : « séparer notifications en 3 liens: Réservations, Messages et Abonnement ».
- **Ce qui est retenu** : sur la page de l'offre, après « Calendrier », trois liens (`bookings`, `messages`, `subscription_notifications`) ouvrent `/notifications/filtered` avec `{for_offer: id, type: booking | offer_message | subscription}` ; chacun montre ses cartes non lues en deuxième ligne (un fil compte pour une). L'offre et le type sont fixés : `NotificationFilter::fixedType()` (nouveau, au contrat ; l'offre le donne quand `for_offer` est là) fait servir « Type » en champ caché — pas affiché, pas compté dans le badge, gardé par « Effacer » ; « Statut » reste, avec les statuts du type.
- **Motif** : demande de l'humain ; tout est servi, aucune version de l'app.
- **Portée** : `OfferSpaceMenu`, `OfferNotificationFilter`, `NotificationFilters` (`fixedType`, `classesOf`), le contrat `NotificationFilter` (Partner et Subscription : `null`) ; textes `offer::offer.space.bookings|messages|subscription_notifications`.
- **Corollaires** : deux liens portent « Abonnement » sur la page (les notifications d'abonnement et la page de l'abonnement) ; le titre de l'écran ouvert reste « Demandes », fixé dans l'app (`notifications.requests`). Tests : `OfferSpaceApiTest`, `NotificationFiltersTest::test_a_link_of_the_offer_page_fixes_the_type_too`.
- **Tranché par** : humain (les trois liens) ; session (type caché, icônes), 2026-12-05
