# `2026-12-15` — Page d'une offre hors pack : « Choisir un pack » ou « Prendre un pack »

- **Type** : décision
- **Question posée** : « faut-il garder le bouton choisir un pack dans la page de l'offre ? », puis, à la proposition
  de le garder toujours hors pack : « oui, fais-le et renommer "Dans aucun pack" par choisir/prendre un pack comme tu
  le proposes » (humain, chat du 2026-12-15).
- **Décision** : une offre hors pack n'est jamais affichée (décision 2026-12-15-offre-affichee-seulement-dans-un-pack) ;
  sa page annonce donc toujours l'étape qui manque :
  - un pack du compte a une place : « Choisir un pack », en deuxième ligne du lien « Pack » et en bouton du bas ; les
    deux ouvrent le formulaire dans un panneau (le bouton, en page) ;
  - aucun pack n'a de place : « Prendre un pack », en deuxième ligne du lien et en bouton du bas ; les deux ouvrent
    « Tarifs » (le bouton par le lien `/lists/subscription.pricing.offer`).
  « Dans aucun pack » disparaît. Dans un pack : le nom du pack sous « Pack », pas de bouton du bas (inchangé).
- **Motif** : le bouton disparaissait justement quand aucun pack n'avait de place, alors que l'offre restait invisible.
- **Portée** : serveur seulement — `OfferSpaceMenu` (deuxième ligne et `footer`), `OfferSpaceApiTest`,
  `PackPurchaseTest`, `SubscriptionPackTest`.
- **Tranché par** : humain.
