# Bloc « À la une » : ses vues comptées par le serveur, au choix de ses cartes

- **Type** : décision
- **Date** : 2026-12-20
- **Tranché par** : humain, chat du 2026-12-20 (« bloc a la une vues doit compter coté serveur une fois que les 4 annonces sont sélectionnées car elles seront affichées et c'est le premier bloc »)

## Décision

Dès que le serveur choisit les cartes du bloc « À la une » (une réponse de l'accueil), chacune compte une vue, et celles
qui y sont par leur abonnement aussi une vue « À la une » (`featured_views`) ; rien pour son propriétaire. L'accueil ne
sert plus `featured_seen` et `POST /v1/offers/views` refuse la zone `featured` : l'app ne signale plus ce bloc.

## Motif

Premier bloc de l'accueil, toutes ses cartes affichées d'un coup : choisies, elles sont vues.

## Portée et corollaires

- Exception à la décision 2026-12-20-vues-reelles, pour ce seul bloc ; les carrousels et la recherche restent comptés
  par l'app.
- Pas de nouvelle version de l'app : sans adresse servie, elle ne signale rien (sa capacité de grille reste, générique).
- Les clics « À la une » ne changent pas (`?from=featured`).
