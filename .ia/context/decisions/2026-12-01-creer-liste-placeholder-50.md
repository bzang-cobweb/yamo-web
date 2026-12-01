# `2026-12-01` — « Créer une liste » : le libellé dans le champ, 50 caractères au plus

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « formulaire créer un favoris liste mettre le texte du
  label dans le place holder et enlever le panel et limiter le nom à 50 caractères max ». « Enlever le panel » est lu
  comme « enlever le label » (décidé seul, signalé dans la réponse).
- **Ce qui est retenu** :
  - `WishlistCreateForm` : « Nom de la liste » devient le texte d'exemple du champ ; le libellé n'est plus affiché
    (`hideLabel()`), gardé pour l'accessibilité et les messages d'erreur.
  - `Wishlist::NAME_MAX_LENGTH` passe de 60 à 50 : la création, le renommage (`WishlistForm`) et l'API
    (`PUT /offers/{offer}/favorite`) suivent la même limite. Les noms existants plus longs restent ; ils devront être
    raccourcis à leur prochain renommage.
- **Motif** : la demande ; une seule longueur pour un nom de liste (règle `serveur-d-abord` : rien dans l'app).
- **Portée** : web (`Wishlist`, `WishlistCreateForm`, `WishlistApiTest`).
- **Tranché par** : l'humain (demande dans le chat) ; la limite étendue au renommage : décidé seul.
