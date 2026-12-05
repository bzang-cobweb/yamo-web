# `2026-12-05` — Fil d'abonnement validé : en tête, la pastille d'affichage de la carte

- **Type** : décision
- **Complète** : 2026-12-04-encadre-statut-seul.md, 2026-12-05-deux-pastilles.md
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « si validé affiché dans abonnement le même statut que
  sur les cards ».
- **Ce qui est retenu** : en tête de la page d'une notification d'abonnement, l'abonnement validé montre la pastille
  d'affichage de la carte de l'offre ou du partenaire (« Affiché jusqu'au 8 déc. 2027 », « Affiché, expire dans 2 jours »,
  « Expiré le … »), avec son ton ; en attente ou refusé, le statut de l'abonnement (« En attente de paiement »,
  « Refusé »). Le contrat `Subscribable` gagne `subscriptionDisplayTag(string $locale)` (libellé et ton), qu'`Offer` et
  `Partner` servent depuis `displayTag()`.
- **Portée** : `Subscribable`, `Offer`, `Partner`, `AddSubscriptionToNotificationThread`, tests ; aucun changement de
  l'app.
- **Tranché par** : humain
