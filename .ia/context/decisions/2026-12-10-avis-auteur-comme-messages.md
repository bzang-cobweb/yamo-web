# `2026-12-10` — « Avis sur vous » : l'auteur en tête, comme sur « Messages »

Complète : 2026-12-10-avis-en-cartes.md

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « avis sur vous mettre le propriétaire comme sur les messages ».
- **Décision** : une carte de « Avis sur vous » commence par l'auteur de l'avis comme une carte de « Messages » : sa photo
  (selon sa confidentialité), sinon l'icône d'utilisateur (pas d'initiales hors d'un groupe), son nom, la date de l'avis
  dessous ; puis les étoiles et l'offre ; puis le texte (ou « Déjà donné… » tant qu'il est caché). Côté client, l'auteur
  est le propriétaire ; côté annonceur, le membre. Le séjour n'est plus sur la carte (la carte ouvre la réservation).
- **Puis** : l'offre passe sur sa propre ligne, en gras, juste sous le bloc de l'auteur ; les étoiles seules dessous
  (demande de l'humain : « cards avis sur vous mettre le titre de l'offre après le bloc person »).
- **Où** : `MyReviewsListing::item` (vue `received`) ; app : `ListItemCard`, le corps d'un avis reprend l'en-tête en ligne
  (`avatar_inline`) quand il est servi — changement de l'app demandé par l'humain.
- **Tranché par** : l'humain
