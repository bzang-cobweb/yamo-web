# `2026-12-14` — « Tarifs » : le prix par mois des formules de plus d'un mois

- **Type** : décision
- **Question posée** : (demande) « et affiche le montant. mensuel calculé pour les abonnements à plus d'un mois ».
- **Réponse de l'humain** : la demande elle-même.
- **Ce qui est retenu** : sur les pages « Tarifs », la carte d'une formule de plus d'un mois, payante, montre sous sa
  durée son prix, « 90 000 FCFA », puis sur sa propre ligne « 7 500 FCFA par mois » (« les 2 prix sont toujours
  mélangés », l'humain) ; à droite, une pastille verte « −25 % », ce qu'elle fait gagner par
  mois sur la formule proposée la plus chère par mois (aucune sans économie) — après « l'affichage n'est pas clair
  faire un meilleur affichage » (l'humain). Le prix par mois est son prix divisé par sa durée, arrondi
  (`Subscription::monthlyPrice`, le même calcul que la ligne « À partir de », décision
  2026-12-14-tarifs-ligne-a-partir-de). Un mois ou gratuite : le prix seul, comme avant.
- **Motif** : comparer les formules d'un coup d'œil.
- **Portée** : `SubscriptionPricingListing::item`, partenaires et offres (la même liste).
- **Corollaires** : complète la décision 2026-12-05-tarifs-prix-en-gris.
- **Tranché par** : l'humain ; l'application aux offres aussi, la session
