# `2026-12-06` — Les filtres de la recherche suivent le bien et la transaction

- **Type** : décision
- **Question posée** : « est-ce qu'il faut cacher certains filtres en fonction d'autres. exemple cacher location, salle de bain, equipements et règles si on sélectionne terrain » — proposition acceptée : « Oui, applique-les ».
- **Ce qui est retenu** :
  - « Chambres », « Salles de bain », « Équipements » et « Règles » ne s'affichent que si les biens cochés sont tous bâtis, ou si aucun n'est coché : « Terrain » seul (ou avec un autre bien) les cache ;
  - « Règles » est caché aussi quand « Vente » seule est cochée ; « Disponible dès le » l'était déjà (types non meublés seulement) ;
  - la valeur d'un filtre caché est ignorée par le serveur (`Listing::validFilters`) : « 3 chambres » puis « Terrain » trouve les terrains.
- **Non retenu** : limiter les choix de « Transaction » à Location et Vente pour un terrain. Un filtre en puces qui dépend d'un autre n'a aucun choix tant que rien n'est coché dans l'app ; il faudrait changer l'app (`dependentOptions`). Laissé de côté, à proposer.
- **Motif** : réponse de l'humain ; un filtre qui ne peut que vider la liste ne se montre pas.
- **Portée** : `RentalDomain::filters`, `OfferFiltersApiTest`. L'app : rien.
- **Tranché par** : humain, 2026-12-06
