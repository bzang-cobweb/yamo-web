Remplace : 2026-12-01-dix-listes-au-plus.md (la limite fixée dans le code, `Wishlist::MAX_PER_USER`)

# `2026-12-01` — La limite des listes de favoris se règle dans le back-office

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « quel est le meilleur endroit pour mettre ces
  constantes ? » ; recommandation (une règle métier : un réglage du back-office, comme les nombres de l'accueil ; la
  longueur d'un nom reste une constante du modèle) ; puis : « déplace la limite des listes dans les réglages du
  back-office ».
- **Ce qui est retenu** : colonne `settings.max_wishlists` (nullable), champ « Listes de favoris par membre » dans
  l'onglet « Utilisateurs » de la page Application (1 à 50) ; `Setting::maxWishlists()`, 10 sans réglage
  (`Setting::MAX_WISHLISTS_DEFAULT`). `WishlistService::canCreateList()` et le refus de `PUT …/favorite` la lisent ;
  `Wishlist::MAX_PER_USER` est retiré. `Wishlist::NAME_MAX_LENGTH` (50) reste une constante du modèle. Le reste de
  2026-12-01-cinq-listes-au-plus tient (« Récemment consultés » ne compte pas, plus de bouton au maximum, refus sur
  `name`).
- **Motif** : la demande ; un administrateur la change sans développeur ni mise en ligne (règle `serveur-d-abord`).
- **Portée** : web (migration `2026_12_01_160000_add_max_wishlists_to_settings`, `Setting`, `SettingResource`, textes
  `settings` fr/en/de, `Wishlist`, `WishlistService`, `OfferFavoriteRequest`, `WishlistPickerListing`, `WishlistApiTest`).
- **Tranché par** : l'humain (choix dans le chat)
