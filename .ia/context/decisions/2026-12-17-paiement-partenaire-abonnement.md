# `2026-12-17` — « Paiement » du fil d'abonnement d'un partenaire : « Abonnement », les mois et le prix

- **Type** : décision
- **Question posée** : « fil messages menu paiement pour partenaire renommer pack par abonnement et mettre juste le prix
  et les mois » (humain, chat du 2026-12-17).
- **Décision** : dans « Paiement » du fil d'abonnement d'un partenaire, la ligne de l'abonnement est « Abonnement :
  1 mois · 2 000 FCFA » (ses mois et son prix), plus « Pack : 1 offre · 2 000 FCFA / mois ». Les packs d'offres
  gardent leur ligne.
- **Mécanisme** : `AddSubscriptionToConversation`, la ligne d'un abonnement quand le pack a un propriétaire
  (`SubscriptionPack::owner()`).
- **Portée** : serveur seulement ; test `SubscriptionTest`.
- **Tranché par** : humain.
