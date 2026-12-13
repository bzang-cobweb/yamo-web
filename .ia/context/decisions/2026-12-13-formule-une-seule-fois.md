# `2026-12-13` — Une formule d'abonnement « une seule fois par offre ou partenaire »

- **Type** : décision
- **Question posée** : « une fois l'abonnement gratuit terminé je veux décider si la formule gratuite reste proposée et
  ceci par pays. fais moi une proposition » ; l'humain a retenu « le réglage sur l'abonnement » (chat du 2026-12-13).
- **Décision** : chaque formule (table `subscriptions`) a une case « Une seule fois par offre ou partenaire »
  (`once_per_target`, décochée par défaut). Cochée, une offre ou un partenaire qui a déjà eu un abonnement **validé** de
  cette formule ne la voit plus parmi les formules proposées (« Choisir un abonnement », « Prolonger », le menu du fil),
  et le serveur la refuse s'il la reçoit quand même. Les formules étant par pays et par type, le réglage l'est aussi.
- **Décidé seul (nuit)** : la règle vaut pour toute formule, payante comprise (une promotion de lancement), pas
  seulement la gratuite ; une demande refusée ou en attente ne compte pas comme « déjà eue » ; une colonne « Une seule
  fois » dans la liste des formules du back-office.
- **Portée** : migration additive `2026_12_23_100300_add_once_per_target_to_subscriptions`, `Subscription`,
  `SubscriptionService::plansFor` (donc `planFor`), `SubscriptionForm`, `SubscriptionTable`, traductions fr/en/de,
  tests.
- **Tranché par** : humain (le principe) ; session de nuit (les points « Décidé seul »).
