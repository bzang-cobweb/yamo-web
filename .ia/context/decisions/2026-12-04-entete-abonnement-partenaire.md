# `2026-12-04` — Le fil d'abonnement d'un partenaire a son nom en titre

- **Type** : décision
- **Complète** : 2026-12-04-fil-abonnement-partenaire-a-part.md, 2026-12-04-fil-abonnement-etapes.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « le lien abonnement pourquoi le titre n'est pas le nom du
  partenaire ? » (seul le fil d'abonnement d'une offre avait un en-tête).
- **Ce qui est retenu** : la page d'une notification d'abonnement d'un partenaire (`subscription:partner:{id}`) a
  l'en-tête du partenaire, comme son fil : son nom en titre de la page, vers sa page (`AddPartnerToSubscriptionThread`,
  module Partner) ; dessous, « Abonnement · 12 mois ».
- **Motif** : le même titre que pour une offre.
- **Portée** : web : `AddPartnerToSubscriptionThread`, `Partner\EventServiceProvider` ; test `SubscriptionTest`. Rien
  dans l'app.
- **Tranché par** : l'humain (constat).
