# `2026-12-11` — Page d'une offre : la photo en rectangle

- **Type** : décision
- **Question posée** : « mettre l'image rectangulaire sur la page de l'offre » (humain, chat du 2026-12-11).
- **Décision** : l'en-tête de la page d'une offre (« Mes offres » → une offre) sert `image_shape: rounded` : la photo en
  rectangle aux coins arrondis, comme la page d'une réservation, et non plus ronde.
- **Motif** : la demande ; une photo de logement se lit mal dans un rond.
- **Portée** : `OfferSpaceMenu::page` ; serveur seulement (l'app connaît déjà la forme, décision 2026-12-10-avis-photo-et-regle).
- **Corollaires** : sans photo, la place vide prend la même forme.
- **Tranché par** : humain.
