# `2026-12-16` — Un achat est rattaché à son pack seul : plus de morph dans `user_subscriptions`

- **Type** : décision
- **Question posée** : « pourquoi j'ai toujours subscribable_type et subscribable_id dans user_subscriptions ? », puis
  « oui, retire-les » (humain, chat du 2026-12-16).
- **Décision** : les offres et les partenaires s'abonnant tous par un pack (décision 2026-12-16-pack-partenaire), un
  achat n'a plus que `subscription_pack_id`, obligatoire, supprimé avec son pack ; `subscribable_type` et
  `subscribable_id` sont retirés. Les abonnements d'une offre ou d'un partenaire sont ceux de son pack. Au back-office, le
  filtre « Type » lit le type du pack (« Pack » pour les offres, « Partenaire »).
- **Données** : le pack repris du morph quand il manquait ; les achats d'un pack supprimé depuis, retirés ; un achat
  d'offre d'avant les packs sans pack reçoit un pack à lui, sans dates ; s'il en reste sans pack, la migration s'arrête.
- **Mécanisme** : migration `2026_12_24_101000_drop_subscribable_from_user_subscriptions` (réversible) ;
  `UserSubscription::target()` est son pack, `packsWhoseLatestIs()` ; `HasSubscriptions::subscriptions()` et
  `SubscriptionPack::subscriptions()` par `subscription_pack_id` ; `SubscriptionService::request()` n'accepte qu'un pack.
- **Portée** : serveur seulement, migration de données ; tests du module Subscription, `PartnerSpaceApiTest`,
  `CountryAndDisplayPeriodTest`.
- **Tranché par** : humain.
