# `2026-12-05` — La recherche n'a plus de filtre « Ville »

Remplace : 2026-11-25-ville-selon-region.md et 2026-11-27-ville-liste-deroulante.md (en partie : la recherche)

- **Type** : décision
- **Question posée** : « page de recherche filtres enlever le filtre ville ».
- **Ce qui est retenu** : la recherche (`offer.browse`) ne sert plus « Ville » ; la région (obligatoire) reste en tête des filtres. Un `filter[city]` envoyé par une ancienne app est ignoré (champ inconnu). La ville se cherche toujours par son nom dans le champ de recherche. « Mes offres » garde sa « Ville ».
- **Mécanique** : `FiltersOffers::offerFilters(..., withCity: false)` pour la recherche seulement.
- **Motif** : demande de l'humain ; servi, aucune version de l'app.
- **Corollaires** : `OfferFiltersApiTest` (plus de « Ville », un ancien filtre ignoré ; les cas qui filtraient par ville passent par la recherche), `OfferVisibilityApiTest` (plus d'aide `cities()`).
- **Tranché par** : humain, 2026-12-05
