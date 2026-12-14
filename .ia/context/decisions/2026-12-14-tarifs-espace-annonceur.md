# `2026-12-14` — « Tarifs » des offres dans « Espace annonceur »

- **Type** : décision
- **Question posée** : (demande) « mettre lien tarifs dans espace annonceur ».
- **Réponse de l'humain** : la demande elle-même.
- **Ce qui est retenu** : comme pour les partenaires (décision 2026-12-14-tarifs-partenaires-espace-partenaire), un lien
  « Tarifs » (liste `subscription.pricing.offer`) dans le groupe « Espace annonceur » du profil, juste sous « Mes
  logements », proposé quand « Mes logements » l'est ; dessous, « Essai gratuit pendant X mois » s'il existe un pack à
  0, sinon « À partir de X par mois » (le plus bas prix par mois des packs proposés) ; le menu ⋮ de « Mes logements »
  n'a plus que « Ajouter ».
- **Motif** : les tarifs de chaque espace s'y trouvent.
- **Portée** : `OfferServiceProvider` (lien du profil), `OfferListing::headerActionsFor`.
- **Corollaires** : remplace, pour les offres, l'entrée « Tarifs » du menu ⋮ (décision 2026-12-04-menu-abonnements).
- **Tranché par** : l'humain ; la place sous « Mes logements » et la deuxième ligne, la session (comme les partenaires)
