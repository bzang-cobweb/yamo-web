# `2026-12-12` — Cartes de « Mes offres » : les non lus en rond vert en haut à droite, plus de menu ⋮

Remplace (en partie) : 2026-12-09-conversation-par-pages-et-mes-offres.md — le compteur « x messages non lus » de la
carte.

- **Type** : décision
- **Question posée** : « mes offres cards remplacer x messages non lus par le petit rond vert à la position en haut à
  droite », puis « il n'y a plus de menu 3 petits points sur les cards mes offres » (humain, chat du 2026-12-12).
- **Décision** :
  - la carte sert le nombre de messages non lus de l'offre en rond vert (`unread_count`), plus en pastille de texte ;
    toucher la carte ouvre sa page, où « Messages » les liste ;
  - le statut de l'offre (« Publiée »…) est servi en haut à gauche de la photo (`tagLeft`), le rond vert prend le haut à
    droite ;
  - la liste ne déclare plus de menu ⋮ (il était vide : les actions sont sur la page de l'offre) ;
  - app : un menu déclaré sans entrée n'occupe plus le haut à droite de la photo.
- **Motif** : la demande ; le même repère des non lus que sur les autres cartes.
- **Portée** : `OfferListing` ; app (dépôt mobile) — `ItemPicture` (`menuTopRight`), `ListItemCard`, test.
- **Tranché par** : humain.
