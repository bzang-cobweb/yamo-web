# `2026-12-06` — « Transaction » dans la recherche : les choix du formulaire de l'offre selon le bien

Complète : 2026-12-06-filtres-selon-bien-transaction.md (son « Non retenu »)

- **Type** : décision
- **Question posée** : « Je modifie aussi l'app pour limiter la Transaction d'un terrain ? » — « oui appliquer les mêmes règles que le formulaire de l'offre ».
- **Ce qui est retenu** :
  - serveur : le filtre « Transaction » dépend de « Bien », avec les mêmes choix que le formulaire (`RentalDomain::rentalTypeOptions`, une seule définition) : Location et Vente pour tout bien, Location meublée et Colocation pour un bien bâti ; un choix qui ne va pas avec les biens cochés est ignoré ;
  - app : un filtre en puces dont le parent n'a rien de coché propose tous ses choix (`dependentOptions`) ; changer de bien garde les choix encore proposés au lieu de tout vider (`FilterForm`). Une liste (non en puces) sans parent choisi reste sans choix, comme avant.
- **Motif** : réponse de l'humain ; la recherche ne propose que ce qui existe.
- **Portée** : `RentalDomain`, `OfferFiltersApiTest` ; app : `features/form/utils/values.ts`, `features/list/screens/FilterScreen.tsx`, leurs tests. Il faut une nouvelle version de l'app pour la partie app (pas encore déployée).
- **Tranché par** : humain, 2026-12-06
