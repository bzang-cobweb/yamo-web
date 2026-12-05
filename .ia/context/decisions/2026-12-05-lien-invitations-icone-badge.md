# `2026-12-05` — « Invitations en attente », sous la recherche, avec une icône et le nombre en pastille

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « mettre icone invitations en attente et badge nombre comme
  le lien filtres ».
- **Ce qui est retenu** :
  - le lien sous la recherche de « Mes partenaires » se dessine comme « Filtres » : une enveloppe, « Invitations en
    attente », le nombre d'invitations ouvertes dans une pastille ; il ouvre toujours « Invitations en attente » ;
  - capacité générique : `top_link` peut porter `icon` (iOS, Android) et `count` ; l'app dessine alors le lien avec
    `FilterLink` (icône au choix) ; sans eux, un lien simple ;
  - la ligne grise « 1 invitation en attente » sous « Mes partenaires », dans « Mon espace », ne change pas.
- **Motif** : le même dessin que le lien voisin ; le nombre se lit d'un coup d'œil.
- **Portée** : `Listing::topLinkFor()` (contrat), `MyPartnerListing`, `PartnerInvitation::pendingCount()`,
  `PartnerInvitationTest` ; app : `FilterLink` (`icon`), `List` (`ListCreate.icon`, `count`), types,
  `ProfileListScreen`, test. **Nouvelle version de l'app** nécessaire (comme le lien sous la recherche).
