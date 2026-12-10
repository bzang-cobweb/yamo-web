# `2026-12-10` — La carte d'un avis de « Vos avis » : l'offre, le séjour, la note et la date, le texte

Complète : 2026-12-10-avis-en-cartes.md, 2026-12-10-avis-italique.md

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « sur cards vos avis, mettre séjour/visite du xxxx en dessous
  de titre de l'offre. sur la ligne en dessous, mettre la note et la date et la dernière ligne le message ».
- **Décision** : une carte de « Vos avis » montre, dans l'ordre : le titre de l'offre ; « Séjour du … au … » (« Visite
  le … ») en gras, suivi du membre noté côté annonceur ; les étoiles et la date de l'avis ; le texte, en italique.
- **Où** : `MyReviewsListing::item` (vue `given`, la ligne en `highlight`) ; app : `ListItemCard`, un avis montre sa ligne
  mise en avant sous le titre — changement de l'app demandé par l'humain.
- **Tranché par** : l'humain
