# `2026-12-15` — « Packs » : à quoi sert un pack, et son paiement, en tête

- **Type** : décision
- **Question posée** : « les packs afficher un message qui indique à quoi sert un pack à la place du message actuel »,
  puis « mentionner aussi le paiement d'un pack » (humain, chat du 2026-12-15).
- **Décision** : en tête de « Packs » (les formules des offres), sous « Offres », à la place de « Un abonnement payé et
  validé pour être affiché. » : « Un pack permet de regrouper et d'afficher vos offres pendant sa durée (« pack permet de regrouper et
  d'afficher vos offres … »). Un pack payant se règle hors de
  l'application et démarre dès réception du paiement. » (« Un pack payant se règle … ») Deux phrases : une première version, plus longue (choix du nombre d'offres et
  de la durée, instructions dans les notifications, ajout des offres), a été jugée « texte trop long ». Le paiement est décrit comme ailleurs dans l'app (« Prendre ce pack »,
  `subscription.extend.payment`) ; « payant » parce que l'essai gratuit ne se paie pas. « Tarifs » des partenaires garde
  sa ligne.
- **Corollaire** : plus de type « Offres » au-dessus du texte (« ne plus afficher le type de l'abonnement ») : le titre
  « Packs » le dit déjà. « Tarifs » des partenaires garde son type « Partenaires ».
- **Mécanisme** : `OfferPricingListing::headingFor()`, clé `subscription::subscription.pricing.offer_intro` (fr, en, de).
- **Portée** : serveur seulement ; test `SubscriptionPricingTest`.
- **Tranché par** : humain (le texte, rédigé par l'agent, est à reprendre s'il ne convient pas).
