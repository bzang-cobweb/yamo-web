# `2026-12-10` — « Vos avis » et « Avis sur vous » en cartes

Complète : 2026-12-10-avis-filtre-en-haut.md

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « mettre vos avis et avis sur vous dans des cards ».
- **Décision** :
  - Un avis de liste peut être servi dans une carte, avec son cadre (`ListItem::reviewLayout(framed: true)`, servi
    `framed: true`) ; par défaut, un trait entre les avis, comme sur la fiche d'une offre (inchangé).
  - « Vos avis » et « Avis sur vous » sont en cartes, comme « Avis à donner ».
  - Dans un avis, la ligne sous le titre (« · l'auteur · le séjour ») ne déborde plus de la carte : elle passe à la ligne
    à côté des étoiles.
- **Portée** : web (`packages/form` : `ListItem` ; `MyReviewsListing`) ; app : `ListItemCard` (`framed`, la ligne qui
  rétrécit), type `framed` — changement de l'app demandé par l'humain.
- **Tranché par** : l'humain
