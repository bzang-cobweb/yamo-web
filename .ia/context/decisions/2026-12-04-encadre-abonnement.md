# `2026-12-04` — L'encadré d'un abonnement en tête de la page de sa notification

- **Type** : décision
- **Complète** : 2026-12-04-recapitulatif-centre-sans-bordure.md, 2026-12-04-fil-abonnement-etapes.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « mettre aussi l'encadré pour une notification pour
  abonnement ».
- **Ce qui est retenu** : en tête de la page d'une notification d'abonnement, comme le récapitulatif d'une demande
  (centré, sans bordure) : la pastille du statut réel de l'abonnement (« En attente de paiement », « Validé »,
  « Refusé »), en titre sa durée et son prix (« 3 mois · 13 500 FCFA »), en texte sa référence et, validé, jusqu'à
  quand (« Référence STAY-AB12CD · jusqu'au 4 mars 2027 »). C'est l'abonnement de la notification ouverte. Le
  listener `ShowSubscriptionTextInInfo` devient `AddSubscriptionToNotificationThread` (l'encadré et le texte dans
  « Info »).
- **Motif** : la demande ; l'essentiel sans ouvrir « Info ».
- **Portée** : web : `AddSubscriptionToNotificationThread`, `Subscription\EventServiceProvider`, traductions ; test
  `SubscriptionTest`. Rien dans l'app (encadrés servis, `centered`, `bordered`).
- **Tranché par** : l'humain (demande dans le chat) ; le contenu de l'encadré par Claude.
