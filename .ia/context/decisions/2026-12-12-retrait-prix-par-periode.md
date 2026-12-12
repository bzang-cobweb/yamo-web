# `2026-12-12` — Retrait des prix par période

Remplace : 2026-12-11-prix-par-periode.md

- **Type** : décision
- **Question posée** : « le prix de la période n'est pas visible au public. Ça complexifie l'app, est-ce vraiment une
  bonne idée ? » ; Claude a recommandé le retrait ; l'humain : « Remove them » (chat du 2026-12-12).
- **Constat** : le client ne voyait que le prix de base (fiche, formulaire « Réserver ») ; le total calculé jour par
  jour n'apparaissait qu'après l'envoi de la demande. Le montrer pendant le choix des dates, ou régler les prix depuis le
  calendrier, demandait des changements de l'app.
- **Décision** : plus de prix par période. Le total d'un séjour est le prix d'un jour × le nombre de jours, moins la
  réduction à la semaine ou au mois (inchangée, décision 2026-12-11-reductions-semaine-mois). Retirés : l'entrée « Prix
  par période » de la page d'une offre, sa liste, son formulaire, ses routes, son modèle, ses textes.
- **Conservé** : la table `offer_prices` reste en base, vide et inutilisée — pas de migration qui la supprime (rien
  d'irréversible) ; à supprimer plus tard si besoin.
- **Portée** : `StayPricing`, `Offer`, `OfferSpaceMenu`, `OfferServiceProvider`, routes, lang `offer.prices.*` (fr, en,
  de), tests. Serveur seulement.
- **Tranché par** : humain, sur recommandation de Claude.
