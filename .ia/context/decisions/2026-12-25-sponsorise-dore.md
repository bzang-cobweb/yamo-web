Remplace (en partie) : 2026-12-20-annonce-sponsorisee.md (la pastille grise)

# `2026-12-25` — La pastille « Sponsorisé » est dorée

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-25 : « la pastille sponsorisé en couleur dorée ».
- **Décision** : « Sponsorisé » est sur fond doré (`#B8860B`), texte blanc, partout où elle s'affiche.
- **Tranché par** : humain, 2026-12-25 ; la nuance, foncée pour que le texte blanc se lise, par la session.
- **Motif** : la distinguer des pastilles grises d'un statut.
- **Portée** : le serveur sert le ton `gold` (`OfferBrowseListing::sponsored`) ; l'app apprend cette couleur (`TONE_COLORS`), utilisable par
  toute autre pastille.
- **Corollaires** : une app sans cette mise à jour garde la pastille grise.
