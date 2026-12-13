Remplacée par : 2026-12-13-membres-partenaire-icone.md

# `2026-12-05` — Liste des membres : la photo ronde, sinon les initiales

- **Type** : décision
- **Complète** : 2026-12-05-page-partenaire-membres-historique-statistiques.md
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : un membre sans photo montrait l'icône d'image manquante,
  carrée ; proposition : ses initiales dans un cercle, comme ailleurs dans l'app ; réponse : « Oui, les initiales ».
- **Ce qui est retenu** :
  - `ListItem::avatar(?string $url, string $initials)` : une personne, servie avec `image_layout: 'avatar'` et
    `initials` ; capacité générique, utilisable par toute liste de comptes ;
  - la liste des membres d'un partenaire (`PartnerMembersListing`) l'utilise ;
  - app : `ListItemCard` place une carte `avatar` comme une image à gauche et dessine le composant `Avatar` du profil
    (photo ronde, sinon les initiales dans un cercle), à la taille de l'image de gauche.
- **Portée** : `packages/form` (`ListItem`), `PartnerMembersListing`, tests ; app : `ListItemCard`, type `ListItem`
  (même version que 2026-12-05-page-partenaire).
- **Tranché par** : humain
