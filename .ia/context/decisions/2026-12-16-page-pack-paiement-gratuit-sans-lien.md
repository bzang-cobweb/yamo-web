# `2026-12-16` — Page d'un pack gratuit : « Paiement » sans lien

- **Type** : décision
- **Question posée** : « page pack pas de lien sur le bloc paiement si pack gratuit » (humain, chat du 2026-12-16).
- **Décision** : sur la page d'un pack dont l'achat est gratuit, la ligne « Paiement » reste, avec « Gratuit » en
  deuxième ligne, mais ne s'ouvre plus (rien à payer, pas de référence). Un pack payant garde son panneau « Paiement ».
- **Mécanisme** : `PackSpaceMenu::page()`, l'entrée `payment` en `info: true` quand `purchase()->amount` vaut 0 (la ligne
  qui montre sans ouvrir, déjà servie ailleurs).
- **Portée** : serveur seulement ; test `MyPacksTest`.
- **Tranché par** : humain.
