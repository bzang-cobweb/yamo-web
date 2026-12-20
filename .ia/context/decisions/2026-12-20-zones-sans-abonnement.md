# Les vues et les clics de l'accueil vont dans la colonne de leur zone, abonnement ou non

- **Type** : décision
- **Date** : 2026-12-20
- **Tranché par** : humain, chat du 2026-12-20 (« meme s'il n'y a pas d'abonnement les vues et les clics à l'accueil doivent préciser aller dans les bonnes colonnes featured, ... »)

## Décision

Une carte compte là où elle est affichée, pas selon son abonnement :
- **Bloc « À la une »** : toutes ses cartes, à la une par abonnement ou choisies en complément, comptent leurs vues
  (au choix des cartes) et leurs clics (`?from=featured`) dans `featured_views` / `featured_clicks`.
- **Carrousel de la région** : toutes ses cartes dans `region_*` (décisions 2026-12-20-vues-carrousel-region et
  2026-12-20-clics-carrousel-region) ; la tête du carrousel par abonnement (« En vedette dans la région ») aussi dans
  `boosted_*`, place qui n'existe que par un abonnement.
- Un clic compte dans la zone que dit le lien de la carte, sans revérifier l'abonnement à l'ouverture.
- « Statistiques » montre la ligne d'une zone quand l'annonce y a un abonnement ou des chiffres sur 30 jours.

## Portée et corollaires

- Remplace, pour le bloc « À la une », la règle « seulement celles à la une » de la décision
  2026-12-20-statistiques-zones-mises-en-avant.
