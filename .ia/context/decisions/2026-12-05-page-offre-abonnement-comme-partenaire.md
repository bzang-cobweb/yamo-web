Remplacée par : 2026-12-05-page-offre-reservations-abonnement.md

# `2026-12-05` — Page de l'offre : un seul « Abonnement », comme sur la page d'un partenaire

Remplace : 2026-12-05-notifications-offre-trois-liens.md (en partie : le lien « Abonnement » des notifications)

- **Type** : décision
- **Question posée** : « Abonnement lien comme celui de partenaire ».
- **Ce qui est retenu** : le lien « Abonnement » des notifications (`subscription_notifications`) est retiré. Reste le lien « Abonnement » de la page, le même que celui d'un partenaire (`ExtendAction::pageTarget`) : le fil de son abonnement ouvert sur sa dernière notification, sinon « Prolonger », sinon l'historique ; son affichage en deuxième ligne. Les notifications gardent « Réservations » et « Messages ».
- **Motif** : demande de l'humain ; deux liens « Abonnement » se doublaient, et le fil d'abonnement est déjà ouvert par celui de la page.
- **Portée** : `OfferSpaceMenu` ; clé `offer::offer.space.subscription_notifications` retirée (fr, en, de). Le type `subscription` reste fixable par `fixedType()`.
- **Corollaires** : `OfferSpaceApiTest` vérifie qu'« Abonnement » ouvre la dernière notification du fil `subscription:offer:{id}`.
- **Tranché par** : humain, 2026-12-05
