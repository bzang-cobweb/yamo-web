# `2026-12-10` — Les avis reçus montrent le séjour

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « il manque les dates sur les cards avis sur vos offres ».
- **Décision** : sur les cartes « Avis sur vos offres » (annonceur) et « Avis sur vous » (client), le séjour (« Séjour du …
  au … ») s'affiche en gris sous le titre composé de l'offre, sur sa propre ligne, comme sur « Vos avis ». La date de
  l'avis reste sous le nom de l'auteur.
- **Motif** : la demande. Une offre a plusieurs séjours : sans les dates, on ne sait pas lequel est noté.
- **Portée** : serveur seulement (`MyReviewsListing::item`, vue `received`, ligne `line`).
- **Tranché par** : l'humain (demande), session (la même chose côté client, par cohérence).
