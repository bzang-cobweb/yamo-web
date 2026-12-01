Remplace en partie : 2026-12-01-panneau-hauteur-servie.md (« Créer une liste » à la taille maximale)

# `2026-12-01` — « Créer une liste » s'ouvre à la hauteur du formulaire

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « ouvrir la création d'une liste de favoris dans un
  panneau adapté au contenu ».
- **Ce qui est retenu** : `WishlistCreateForm` (`offer.wishlist.create`) sert `fit_content: true` : ouvert depuis
  « Enregistrer dans une liste », le panneau prend la hauteur du formulaire ; la flèche revient à la liste, qui reprend
  la taille maximale.
- **Motif** : la demande.
- **Portée** : web (`WishlistCreateForm`, `WishlistApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat)
