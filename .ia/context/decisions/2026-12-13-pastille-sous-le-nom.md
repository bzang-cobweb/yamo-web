# `2026-12-13` — Membres d'un partenaire : la pastille « Administrateur » sous le nom

- **Type** : décision
- **Question posée** : « mettre la pastille administrateur sous le nom » (humain, chat du 2026-12-13).
- **Décision** : sur la carte d'un membre, la pastille « Administrateur » se place juste sous son nom, plus sur sa
  propre ligne au-dessus de la photo et du texte.
- **Mécanisme** : une position servie, `ListItem::tagBelow()` (`tag.position: below`) ; l'app place alors le statut
  sous le titre. Réutilisable pour toute carte.
- **Portée** : serveur (`ListItem`, `PartnerMembersListing`, test) ; app (`ListItemCard`, types). Changement d'app
  demandé par l'humain.
- **Tranché par** : humain.
