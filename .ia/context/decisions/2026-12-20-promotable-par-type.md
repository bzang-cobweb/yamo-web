# `2026-12-20` — Une mise en avant se reconnaît à son type, pas au modèle de sa cible

- **Type** : conséquence de conception
- **Question posée** : rendre « En vedette » possible pour un partenaire sans changer son abonnement à lui (contrat
  2026-12-20-partenaire-en-vedette, validé par l'humain).
- **Décision** : `SubscribableTypes::isPacked($type)` est vrai pour un modèle `Packable` (une offre), ou pour un type de
  mise en avant (colonne à lui) d'un modèle `Promotable` ; `Packable` étend `Promotable`. Le pack d'une mise en avant
  n'a pas de propriétaire (`owner()`), il a une cible (`promotedTarget()`), dont les administrateurs le gèrent.
- **Motif** : décider par modèle aurait fait passer l'abonnement normal d'un partenaire en packs.
- **Corollaires** : toute nouvelle mise en avant se déclare avec sa colonne (`register(..., column: …)`) sur un modèle
  `Promotable` ; ses textes propres vont dans `promotion.{type}.*`.
- **Portée** : `Modules/Subscription` (`Promotable`, `Packable`, `SubscribableTypes`, `SubscriptionPack`,
  `SubscriptionPackPolicy`, `SubscriptionService`, `ExtendAction`, `SubscriptionExtendForm`, `Subscription::offeredFor`).
- **Tranché par** : session (conséquence du contrat validé).
