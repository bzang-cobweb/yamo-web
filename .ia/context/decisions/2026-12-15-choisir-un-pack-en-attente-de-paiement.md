# `2026-12-15` — « Choisir un pack » propose aussi les packs en attente de paiement

- **Type** : décision
- **Question posée** : « pourquoi le sélecteur de packs a été enlever du lien pack d'une page offre ? » — il n'avait pas
  été enlevé : l'offre était dans le seul pack en cours, l'autre pack attendait son paiement et n'était pas proposé.
  L'agent a relevé l'écart avec « Mes packs », où l'on ajoute déjà des offres à un pack en attente, et proposé de les
  proposer aussi ; l'humain : « Oui, propose-les » (chat du 2026-12-15).
- **Décision** : depuis la page d'une offre (lien « Pack », bouton du bas), « Choisir un pack » propose les packs du
  compte qui courent encore **ou attendent leur paiement**, avec une place libre ; pas ceux refusés ou terminés. Sous son
  nom, un pack en attente dit « 0/1 offre · Paiement en attente » à la place de sa fin. L'offre qui y entre n'a pas de
  dates, donc n'est pas affichée, jusqu'à la validation du paiement (comme depuis « Mes packs »).
- **Remplace** : « Depuis la page d'une offre (« Choisir un pack »), seuls les packs payés ou gratuits sont toujours
  proposés » (décision 2026-12-14-offres-avant-paiement).
- **Mécanisme** : `SubscriptionService::packsFor()` (`isRunning() || awaitsPayment()`), qui sert aussi la validation de
  `join()` ; `SubscriptionExtendForm::packListHint()` (`pack.awaiting_payment`).
- **Portée** : serveur seulement ; tests `SubscriptionPackTest`, `PackPurchaseTest`.
- **Tranché par** : humain.
