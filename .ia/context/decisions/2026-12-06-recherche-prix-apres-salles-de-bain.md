# `2026-12-06` — Filtres des offres : « Prix » après « Salles de bain »

- **Type** : décision
- **Question posée** : « page recherche filtres déplacer le filtre prix après le filtre salle de bain ».
- **Ce qui est retenu** : dans les filtres des offres (Recherche, et toute liste qui reprend `offerFilters`), « Prix » vient juste après « Salles de bain » : région, type de logement, type de location, disponible à partir du, chambres, salles de bain, prix, équipements, règles, membre identifié. Le domaine dit après quel filtre vient le prix (`Domain::priceFilterAfter()`, `bathrooms` pour la location) ; sans indication, le prix reste en tête des filtres du domaine.
- **Motif** : demande de l'humain.
- **Portée** : `FiltersOffers::withPriceFilter`, `Domain`, `RentalDomain` ; servi, aucune version de l'app.
- **Corollaires** : `OfferFiltersApiTest` (ordre des filtres).
- **Tranché par** : humain, 2026-12-06
