Remplacée en partie par : 2026-12-01-panneau-favoris-servi.md (`WishlistPicker` retiré : le panneau est une liste servie)

Remplace en partie : 2026-11-27-listes-de-favoris.md (le panneau du cœur à la hauteur de son contenu)

# `2026-12-01` — Le panneau « Enregistrer dans une liste » s'ouvre à sa hauteur maximale

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « ouvrir le panel avec sa hauteur maximale dans
  ajouter dans favoris ».
- **Ce qui est retenu** : le panneau ouvert par le cœur vide prend la hauteur maximale des panneaux (décision
  2026-11-26-panneaux-taille-maximale) au lieu de celle de son contenu. Les listes occupent la place et défilent quand
  elles dépassent ; « Créer une liste » (puis le nom et « Créer ») reste en bas du panneau.
- **Motif** : la demande.
- **Portée** : app (`FavoriteHeart.tsx` : plus de `fitContent` ; `WishlistPicker.tsx` : les listes en `flex: 1`).
- **Tranché par** : l'humain (demande dans le chat)
