Remplacée par : 2026-12-14-pastille-administrateur-en-bas.md (pour les membres)

# `2026-12-13` — Membres d'un partenaire : la pastille « Administrateur » flottante en haut à droite

- **Type** : décision
- **Question posée** : « mettre la pastille administrateur sous le nom », puis « diminuer espace entre nom et pastille
  administrateur », puis « mettre la pastille administrateur flottante en haut à droite » (humain, chat du 2026-12-13).
  La dernière demande l'emporte.
- **Décision** : sur la carte d'un membre, la pastille « Administrateur » flotte en haut à droite de la carte, à la
  place du rond vert des non lus ailleurs ; plus sur sa propre ligne au-dessus de la photo et du texte.
- **Mécanisme** : une position servie, `ListItem::tagTopRight()` (`tag.position: top_right`) ; l'app la place en haut
  à droite de la carte. Réutilisable pour toute carte. La position « sous le titre », essayée dans la soirée, est
  retirée (jamais publiée).
- **Portée** : serveur (`ListItem`, `PartnerMembersListing`, test) ; app (`ListItemCard`, types). Changement d'app
  demandé par l'humain.
- **Tranché par** : humain.
