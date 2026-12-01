# `2026-12-01` — « Renommer » une liste de favoris s'ouvre dans un panneau à la hauteur du formulaire

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « dans détail d'une liste de favoris, renommer ouvre
  le panel avec hauteur adapté au contenu ».
- **Ce qui est retenu** :
  - App : un formulaire du menu « ⋮ » de la barre du haut d'une liste servie s'ouvre dans un panneau (`FormSheet`) au
    lieu d'une page ; envoyé, le panneau se ferme, le message s'affiche et la liste (son titre compris) se recharge.
    Seule la liste de favoris ouverte a ce menu aujourd'hui.
  - Serveur : `WishlistForm` (`offer.wishlist`) sert `fit_content: true` ; « Nom de la liste » dans le champ, sans
    libellé affiché (demande suivante : « enlever le label »), comme « Créer une liste ».
- **Motif** : la demande.
- **Portée** : web (`WishlistForm`, `WishlistApiTest`) ; app (`ProfileListScreen`, `WishlistScreen.test`).
- **Tranché par** : l'humain (demande dans le chat) ; le panneau pour tout formulaire de ce menu : décidé seul.
