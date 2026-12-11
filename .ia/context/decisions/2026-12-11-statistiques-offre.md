# `2026-12-11` — Les statistiques d'une offre : 7 et 30 jours, réservations, occupation, revenus

- **Type** : décision
- **Question posée** : point 3 des propositions pour « Mes offres », retenu par l'humain dans le chat le 2026-12-11
  (« tous les points en mode nuit excepte le 11 »).
- **Décision** : les vues (l'offre servie dans une liste) et les clics (sa fiche ouverte) se comptent aussi **jour par
  jour, à partir de maintenant** (table `offer_daily_stats`, migration additive ; les totaux de `offers` restent). Le
  panneau « Statistiques » de la page de l'offre dit : « Vues » et « Clics » — « 1 234 au total · 56 sur 7 jours · 210
  sur 30 jours » ; « Réservations sur 30 jours » — « 3 réservations · 1,4 % des ouvertures de la fiche » (toutes les
  réservations reçues) ; pour un meublé, « Occupation en décembre » — « 40 % (12 jours sur 31) » (jours couverts par ses
  séjours acceptés ou terminés) et « Revenus de décembre » — le total des séjours acceptés ou terminés qui commencent dans
  le mois (« Aucun séjour accepté » sinon).
- **Motif** : la demande. La conversion se rapporte aux ouvertures de la fiche (pas aux vues en liste) : c'est d'elle
  qu'on réserve. Les revenus sont ceux des réservations (l'app n'encaisse rien).
- **Portée** : `OfferStatistics`, `OfferCounterService` (`record`), `OfferSpaceMenu::statistics` ; textes
  `offer::offer.stats.*`. Serveur seulement.
- **Corollaires** : les 7 et 30 jours partent de zéro le jour du déploiement ; aucune donnée d'avant n'est reconstituée.
- **Tranché par** : session de nuit (lecture retenue d'un point validé par l'humain).
