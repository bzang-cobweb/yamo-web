# `2026-12-19` — Fiche d'une annonce : « Annonceur », son nom vers sa page de profil

- **Type** : décision
- **Question posée** : « page annonce remplacer editeur par annonceur et mettre un lien vers son profil », puis « lien
  juste sur le nom qui va sur la page de profil » et « même si l'annonceur a choisi de cacher son profil ouvrir quand
  même le profil avec le minimum d'info ».
- **Ce qui est retenu** :
  - La section « Éditeur » s'appelle « Annonceur » (en « Advertiser », de « Anbieter »).
  - Pour tout membre connecté le nom de « Publié par » porte un lien vers `/members/{id}`, la page
    complète de son profil ; un visiteur non connecté : sans lien (l'annonceur lui-même aussi, depuis 2026-12-19-fiche-annonceur-sans-restriction). Caché, le profil montre le
    minimum (décision 2026-12-19-profil-minimal).
  - Une ligne de section de la fiche peut porter un `link` servi : l'app l'affiche en lien et l'ouvre (changement
    générique de l'app, accepté par l'humain).
- **Portée** : web (`OfferDetailResource::publisher`, traductions), app (`OfferDetailScreen` `FactRow`, types).
- **Tranché par** : humain
