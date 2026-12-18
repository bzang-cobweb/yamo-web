# `2026-12-17` — Page d'un pack : « Prolonger ce pack » en bas, quand c'est possible

- **Type** : décision
- **Question posée** : « mettre un bouton prolonger pack dans page pack quand c'est possible », puis « enlever le bouton prolonger dans
  offres du pack » (humain, chat du 2026-12-17).
- **Décision** : la page d'un pack a en bas le bouton « Prolonger ce pack » quand il est prolongeable (dans ses derniers
  jours ou fini, rien en attente de paiement, une formule de sa taille proposée, la règle `extend`) ; il ouvre ses
  formules dans un panneau, comme « Prolonger » d'un partenaire. Sinon, pas de bouton. Il quitte le bas de « Offres du pack »
  (qui garde « Ajouter des offres » quand il a une place) ; il reste dans le fil du pack.
- **Remplace** : pas de bouton en bas de la page d'un pack (décision 2026-12-15-page-pack-sans-menu, pour le bouton).
- **Mécanisme** : `PackSpaceMenu::page()` (`footer`, `ExtendAction::record()`, `SubscriptionExtendForm`, `opens_in: sheet`) ;
  `OfferPackListing::footerFor()` sans « Prolonger ».
- **Portée** : serveur seulement ; tests `MyPacksTest`, `PackPurchaseTest`.
- **Tranché par** : humain.
