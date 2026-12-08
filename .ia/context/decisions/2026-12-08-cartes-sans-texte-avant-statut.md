# `2026-12-08` — Plus de « Demande de séjour / de visite » avant le statut sur les cartes

Remplace : 2026-12-08-cartes-type-avant-statut.md (le texte servi ; la capacité de l'app reste)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « finalement enlever le texte ».
- **Ce qui est retenu** : « Demandes reçues » et « Mes réservations » ne servent plus `tag_text` ; dans « Mes
  réservations », le statut revient sur la photo (décision 2026-11-21-reservations-statut-coeur). La capacité
  `tag_text` (`ListItem::tagText()`, affichée par l'app en gras avant le statut) reste, sans usage.
- **Décidé seul** : le statut revient sur la photo, puisqu'il ne l'avait quittée que pour le texte.
- **Motif** : la demande.
- **Portée** : web seulement. Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat)
