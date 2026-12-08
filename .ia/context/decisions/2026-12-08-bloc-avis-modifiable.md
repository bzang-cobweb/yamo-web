Remplacée par : 2026-12-08-bloc-avis-toujours.md

# `2026-12-08` — « Modifier mon avis » se fait depuis le bloc « Votre avis » de la page d'une demande

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « mettre le lien modifier mon avis sur le bloc mon avis
  comme les liens des blocs ».
- **Ce qui est retenu** : sur la page d'une demande (`booking.{id}`), quand l'avis donné est encore modifiable, le bloc
  « Votre avis (note) » porte un crayon et ouvre son formulaire dans un panneau (`form`, `record`, `opens_in: sheet`),
  comme les blocs qui ouvrent un lien. Le bas de page ne montre plus « Modifier mon avis / votre avis » ; il garde
  « Laisser un avis / votre avis » tant qu'aucun n'est donné. Avis figé ou hors règle : une simple ligne.
- **Décidé seul** : les cartes du calendrier, qui reprennent les boutons du bas, perdent aussi « Modifier votre avis » ;
  il reste sur la page de la demande, ouverte par la carte.
- **Motif** : la demande.
- **Portée** : web seulement (`BookingSpaceMenu::review`, `reviewForm`, `actions`). L'app sait déjà ouvrir un bloc en
  panneau (`opens_in`, livré en 1b8ce87).
- **Tranché par** : l'humain (demande dans le chat)
