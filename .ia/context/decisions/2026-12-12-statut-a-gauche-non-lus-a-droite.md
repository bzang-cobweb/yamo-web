# `2026-12-12` — « Mes réservations » : le statut en haut à gauche de la photo, le rond vert en haut à droite

Remplace (en partie) : 2026-12-12-non-lus-flottant-partout.md — la place du rond sur une photo.

- **Type** : décision
- **Question posée** : « mes réservations cards déplacer la pastille statut à gauche et le petit rond vert à sa place »
  (humain, chat du 2026-12-12) ; changement de l'app demandé par l'humain.
- **Décision** :
  - serveur : `ListItem::tagLeft()` sert `tag.position: left` ; la carte de « Mes réservations » l'utilise ;
  - app : un statut sur la photo servi `position: left` va en haut à gauche ; le rond vert des non lus va en haut à
    droite de la photo quand ce coin est libre (ni cœur, ni croix, ni menu, ni statut), sinon en bas à droite.
- **Motif** : la demande ; le statut et le nombre de non lus se lisent d'un coup d'œil, chacun dans un coin.
- **Portée** : `packages/form` `ListItem::tagLeft`, `BookingListing::item` ; app (dépôt mobile) — `ItemPicture`,
  `StatusTagValue.position`, test `ProfileListScreen.test.tsx`. Les autres cartes à photo ne changent pas.
- **Tranché par** : humain.
