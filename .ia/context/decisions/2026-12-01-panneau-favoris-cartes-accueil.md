# `2026-12-01` — « Enregistrer dans une liste » : des cartes comme « Mes favoris » et l'accueil

- **Type** : décision
- **Complète** : 2026-12-01-panneau-favoris-servi.md, 2026-12-01-cartes-en-colonnes-alignees.md
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « pourquoi les cards dans la liste dans enregistrer dans
  une liste n'a pas pris le même style » ; explication (une autre liste servie) et proposition ; réponse : « Oui,
  applique-le ».
- **Ce qui est retenu** : `WishlistPickerListing` sert ses cartes sans `imageSide()` (la photo en haut) et deux par
  ligne (`columnsFor` : 2) ; l'app les aligne comme toute liste à plusieurs colonnes.
- **Motif** : la demande.
- **Portée** : web (`WishlistPickerListing`, `WishlistApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (accord dans le chat)
