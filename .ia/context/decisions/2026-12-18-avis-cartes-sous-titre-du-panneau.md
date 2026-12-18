# Cartes d'avis : le titre de l'annonce sous le titre du panneau qu'elles ouvrent

- **Date** : 2026-12-18
- **Statut** : active (serveur) ; affichage selon l'accord de l'humain pour l'app
- **Demande** : « avis dans espace client chaque cards ouvre un panel mettre le titre de l'annonce comme sous-titre du
  panel » ; « Avis dans espace annonceur chaque cards dans avis client ouvre un panel avec le titre de l'annonce comme
  sous-titre du panel ».

## Décision

`ListItem::tap(subtitle:)` sert `tap.subtitle`. « Avis » : toutes les cartes du membre et les avis reçus de l'hôte le
portent (le titre de l'annonce) ; pas les cartes « À donner » et « Vos avis » de l'hôte (le titre est avant les dates,
2026-12-18-avis-hote-titre-avant-dates).

L'app titre le panneau d'une carte de son libellé et n'a pas de sous-titre : elle doit passer `panel.subtitle` à son
`BottomSheet` (`ProfileListScreen`).
