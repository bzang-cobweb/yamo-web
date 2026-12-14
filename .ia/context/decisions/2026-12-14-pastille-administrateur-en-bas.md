# `2026-12-14` — Membres d'un partenaire : la pastille « Administrateur » en bas

Remplace : 2026-12-13-pastille-en-haut-a-droite.md (pour les membres)

- **Type** : décision
- **Question posée** : « déplacer la pastille administrateur en bas » (humain, chat du 2026-12-14).
- **Décision** : sur la carte d'un membre, la pastille « Administrateur » est en bas du texte, sous « Depuis le … » ;
  plus flottante en haut à droite. (Une pastille flottante en bas à droite a été essayée puis annulée, même chat.)
- **Mécanisme** : une position servie, `ListItem::tagBottom()` (`tag.position: bottom`), réutilisable ; la position
  flottante en haut à droite (`tagTopRight`) reste disponible pour d'autres cartes.
- **Portée** : serveur (`ListItem`, `PartnerMembersListing`, test) ; app (`ListItemCard`, types). Changement d'app
  demandé par l'humain.
- **Tranché par** : humain.
