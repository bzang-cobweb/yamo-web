# `2026-12-05` — Page de l'offre : « Abonnement » exactement comme celui d'un partenaire

Remplace : 2026-12-05-page-offre-reservations-abonnement.md (en partie : « Abonnement »)

- **Type** : décision
- **Question posée** : « abonnement offre ne fonctionne toujours pas comme abonnement partenaire ».
- **Constat** : la page d'un partenaire ouvre le **fil** de son abonnement (sa dernière notification, `/notifications/{id}`) ; l'offre ouvrait une liste filtrée des notifications d'abonnement.
- **Ce qui est retenu** : « Abonnement » de la page de l'offre reprend `ExtendAction::pageTarget`, comme le partenaire : le fil de son abonnement ouvert sur sa dernière notification ; sans fil, le formulaire pour choisir un abonnement (le premier, à tout moment : 2026-12-05-premier-abonnement-a-tout-moment) ; sinon son historique. Le bouton du bas dit « Choisir un abonnement » quand l'offre ou le partenaire n'a encore aucun abonnement (ou jamais de dates), « Prolonger l'abonnement » ensuite.
- **Motif** : demande de l'humain ; un seul lien pour les deux pages.
- **Portée** : `OfferSpaceMenu`, `PartnerSpaceMenu` (libellé du bouton du bas).
- **Corollaires** : `OfferSpaceApiTest`, `SubscriptionTest` (fil, historique, « Choisir un abonnement »).
- **Tranché par** : humain, 2026-12-05
