# `2026-12-16` — Un pack suit sa dernière formule validée

- **Type** : décision
- **Question posée** : un pack prolongé avec une autre formule de sa taille gardait la trace de sa première formule
  (`subscription_packs.subscription_id`, son prix lu sur son premier achat) ; « si le pack suit sa dernière formule
  validée, que se passe-t-il si on valide avant la fin ? » — deux options présentées, « la première option » (humain,
  chat du 2026-12-16).
- **Décision** : à la validation d'un achat d'un pack, le pack prend sa formule (`subscription_id`) ; son prix affiché
  (« Mes packs », sa page) est celui de son dernier achat validé, sinon de son achat. Validé avant la fin de la période
  en cours, il l'affiche dès la validation, même si les derniers jours de l'ancienne formule courent encore : au plus
  les jours où l'on peut prolonger (`extendDays`, 7 par défaut), l'étiquette seule, les dates n'en dépendent pas.
  Écartée : la formule réellement en cours ce jour-là, qui demandait de garder la tranche couverte par chaque achat.
  « Paiement » de sa page reste celui de son achat.
- **Mécanisme** : `SubscriptionService::validateLocked()` (le pack reçoit `subscription_id` avant `extend()`),
  `SubscriptionPack::currentPurchase()` et `priceLabel()`.
- **Portée** : serveur seulement ; test `SubscriptionPackTest`. Vaut aussi pour les futurs packs d'un partenaire
  (« abonnement partner comme celui des offres mais toujours max_items à 1 »).
- **Tranché par** : humain.
