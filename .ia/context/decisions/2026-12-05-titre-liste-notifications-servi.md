# `2026-12-05` — Notifications ouvertes depuis un lien : titre servi, aligné à gauche

Remplace : 2026-11-21-demandes-depuis-logements.md (en partie : le titre toujours « Demandes », centré)

- **Type** : décision
- **Question posée** : « réservations aligner le titre à gauche et garder le nom comme titre, pareil pour messages et abonnement ».
- **Ce qui est retenu** : la réponse de `GET /api/v1/notifications` porte `title` : le nom du lien quand un module restreint la liste (`NotificationFilter::pageTitle()` ; l'offre : « Réservations », « Messages », « Abonnement » quand `for_offer` et le type sont fixés), sinon `null`. L'app (écran `/notifications/filtered`) affiche ce titre, **aligné à gauche** comme « Mes offres » et la page de l'offre ; sans titre servi, « Demandes » (les compteurs des cartes), aligné à gauche aussi.
- **Motif** : demande de l'humain ; titre servi plutôt que passé dans le lien, accord de l'humain pour le changement d'app (« Yes, served title »).
- **Portée** : web `NotificationFilter` (contrat), `NotificationFilters::pageTitle`, `NotificationPageResource`, `NotificationController` ; app `NotificationsScreen`, `useNotifications`, `types.ts`. **Demande une nouvelle version de l'app** ; une version plus ancienne garde « Demandes » centré.
- **Corollaires** : tests `NotificationFiltersTest::test_a_link_of_the_offer_page_fixes_the_type_too`, `NotificationsScreen.test.tsx` (titre servi, à gauche).
- **Tranché par** : humain, 2026-12-05
