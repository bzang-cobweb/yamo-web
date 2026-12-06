# `2026-12-06` — Recherche : le maximum du curseur « Prix » suit la région et le type de location choisis

Complète : 2026-11-27-intervalle-curseur.md

- **Type** : décision
- **Question posée** : « à quoi correspond le prix max du filtre prix ? » ; réponse : le prix le plus haut de toutes les offres visibles du pays, prix par jour et par mois mêlés ; proposé de le faire suivre la région et le type de location choisis ; « oui je le veux ».
- **Ce qui est retenu** : dans la Recherche (`offer.browse`), le maximum du curseur est le prix le plus haut parmi les offres visibles de la région et du type de location **appliqués** (arrondi au pas rond, comme avant) ; aucune offre dans cette sélection : le maximum de toutes. Choisir un type de location dans le panneau des filtres met le curseur à jour à la prochaine ouverture, une fois appliqué (le panneau ne se recharge pas pendant la saisie).
- **Mécanique** : `Listing::filtersFor(array $filters)` (générique, `filters()` par défaut) sert les filtres connaissant ceux déjà choisis ; la validation garde `filters()`. `FiltersOffers::offerFilters(chosen:)`, `PRICE_SCOPE_FILTERS = ['region', 'rental_type']`.
- **Motif** : demande de l'humain ; un loyer mensuel élevé étirait le curseur d'une location meublée à la journée.
- **Portée** : `packages/form` (`Listing`, `ListingResource`), `FiltersOffers`, `OfferBrowseListing` ; servi, aucune version de l'app. Vérifié sur MariaDB (local : 660 000 sans type, 90 000 en meublé).
- **Corollaires** : `OfferFiltersApiTest::test_the_highest_price_follows_the_chosen_region_and_rental_type`.
- **Tranché par** : humain, 2026-12-06
