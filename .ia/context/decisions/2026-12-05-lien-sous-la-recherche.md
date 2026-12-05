# `2026-12-05` — « 1 invitation en attente » est un lien sous la recherche de « Mes partenaires »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : d'abord un bouton du bas (« est-ce qu'on peut rajouter un
  lien x invitation en attente dans le footer ? » ; « Yes, add it »), puis « x invitation en attente au footer est un
  lien », puis « mettre ce lien après le champ de recherche ? » ; réponse : oui, à la place du lien de création, sans
  le bouton du bas ; « oui, fais-le ».
- **Ce qui est retenu** :
  - capacité générique servie : `Listing::topLinkFor()` (`top_link` : libellé et écran de l'app), sous la recherche, à la
    place du lien de création quand il n'y en a pas ; l'app ne le montre que vers un écran qu'elle connaît ; les
    versions actuelles l'ignorent (un champ nouveau, pas `create`, qui ouvrirait un formulaire vide) ;
  - « Mes partenaires » sert « 1 invitation en attente » (« 2 invitations en attente »…) quand le compte a des invitations
    ouvertes : il ouvre « Invitations en attente » (décision 2026-12-05-invitations-en-attente-liste) ;
  - pas de bouton ni de lien en bas de la liste ; la ligne grise sous « Mes partenaires » dans « Mon espace » reste.
- **Motif** : visible en tête sans barre fixe qui prend de la place, à l'endroit des liens de la liste.
- **Portée** : `packages/form` (`Listing`, `ListingResource`), `MyPartnerListing::topLinkFor()`, `PartnerInvitationTest` ;
  app : types, `ProfileListScreen`, `ProfileListScreen.test.tsx`. **Nouvelle version de l'app** nécessaire pour voir le
  lien.
