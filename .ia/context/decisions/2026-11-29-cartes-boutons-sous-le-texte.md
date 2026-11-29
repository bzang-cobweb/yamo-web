# `2026-11-29` — App : au-delà de deux boutons, les boutons d'une carte passent sous le texte

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29, a répondu « Oui, corrige » à la correction proposée. Le
  constat : dans « Numéros de téléphone », la carte d'un numéro supplémentaire non vérifié n'affichait ni le numéro ni
  le pays.
- **Ce qui est retenu** :
  - **Cause** : une carte sans photo posait le texte et les boutons sur une même ligne. Les trois boutons (« Rendre
    principal », « Vérifier », « Supprimer ») prenaient toute la largeur, et il ne restait aucune place pour le texte.
  - **Au-delà de deux boutons** (`MAX_INLINE_ACTIONS`, `ListItemCard`) : la carte passe en colonne. Le texte occupe
    toute la largeur, et les boutons viennent dessous, à droite.
  - **Ligne trop étroite** : les boutons passent à la ligne suivante (`flexWrap`, `ItemActionButtons`).
  - **Deux boutons ou moins** : rien ne change, ils restent à côté du texte.
- **Motif** : le texte d'une carte (ici, le numéro) ne doit jamais disparaître.
- **Portée** : app (`features/list/components/ListItemCard.tsx`, `ItemActionButtons.tsx`). La règle vaut pour toutes
  les listes.
- **Corollaires** : les boutons pleine largeur du calendrier (`fullWidthActions`) ne changent pas.
- **Tranché par** : l'humain (accord dans le chat)
