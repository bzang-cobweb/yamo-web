# `2026-12-14` — Deuxième ligne du lien « Tarifs »

- **Type** : décision
- **Question posée** : (demande) « deuxième ligne lien tarifs à partir de x par mois (prendre le plus bas). si un prix
  à 0 donc gratuit afficher plutot essai gratuit pendant x mois ».
- **Réponse de l'humain** : la demande elle-même.
- **Ce qui est retenu** : sous « Tarifs » dans « Espace partenaire », parmi les formules actives de partenaire du pays
  courant : s'il en est une gratuite, « Essai gratuit pendant X mois » (la plus longue, celle que la formule gratuite
  d'office prend) ; sinon « À partir de X par mois », le plus bas prix d'une formule divisé par sa durée, arrondi (90 000 pour
  12 mois : 7 500 par mois). Retiré un moment (« il n'y aucun abonnement partenaire à 7500 par mois »), puis remis par
  l'humain : « c'est une bonne idée remet le calcul » ;
  aucune formule : pas de ligne. `SubscriptionPricingListing::summary`, réutilisable pour les offres.
- **Motif** : dire d'un coup d'œil ce que coûte l'affichage d'un partenaire.
- **Portée** : `PartnerServiceProvider` (description du lien), traductions `pricing.from` et `pricing.trial`.
- **Corollaires** : la plus longue formule gratuite est retenue (session), comme pour la formule gratuite d'office.
- **Tranché par** : l'humain ; le choix de la plus longue gratuite, la session
