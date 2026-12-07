# `2026-12-07` — Biens d'un membre : un bien sans avis n'a pas de note, comme à l'accueil

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « dans les biens du membre c'est important d'avoir la
  note de chaque bien ». Il a constaté que la note est servie pour chaque bien qui a au moins un avis. Question posée
  ensuite : quoi afficher pour un bien sans avis ?
- **Ce qui est retenu** : « Rien, comme l'accueil ». Dans le carrousel et la liste des biens d'un membre, un bien
  noté montre ses étoiles. Un bien sans avis n'en montre aucune, comme à l'accueil et dans la recherche. Pas de
  « Nouveau ».
- **Motif** : la réponse de l'humain.
- **Portée** : aucun changement de code (`OfferBrowseListing::item`, `ListItem::rating`).
- **Tranché par** : l'humain
