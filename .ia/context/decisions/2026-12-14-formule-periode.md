# `2026-12-14` — Période de proposition d'une formule

- **Type** : décision
- **Question posée** : « ou alors mettre des date de début et de fin ? » ; proposé : garder « Proposé » et ajouter deux
  dates facultatives.
- **Réponse de l'humain** : « oui ajoute les dates mais utiliser les même champs starts_at et expires_at ».
- **Ce qui est retenu** : `subscriptions.starts_at` et `subscriptions.expires_at` (dates, facultatives, migration
  additive). Une formule est proposée si « Proposé » est coché et qu'on est entre son début et sa fin comprise ; une date
  vide ne limite pas (`Subscription::scopeOfferedFor`, seul lecteur : « Tarifs », « Prolonger », formule gratuite
  d'office). Hors période, les abonnements et packs déjà pris restent visibles. Au back-office : « Proposé à partir du »,
  « Proposé jusqu'au » (pas avant le début), colonne « Période » (« Du … au … »).
- **Motif** : programmer une formule (un essai de lancement) sans penser à la décocher.
- **Portée** : formules d'offres et de partenaires.
- **Corollaires** : complète la décision 2026-12-14-formule-cachee-en-cours.
- **Puis** : « starts_at obligatoire, si pas de date de fin expires_at => illimité » : le début est obligatoire au
  back-office (aujourd'hui par défaut) ; les formules sans début le prennent à leur création (migration
  `fill_subscriptions_starts_at`) ; le seeder en pose un ; sans fin, « À partir du …, sans fin ».
- **Tranché par** : l'humain
