# `2026-12-16` — Back-office : filtre « Pays » dans la liste des partenaires

- **Type** : décision
- **Question posée** : « backoffice rajouter filtre pays dans la liste partenaires » (humain, chat du 2026-12-16).
- **Décision** : la liste des partenaires du back-office a un filtre « Pays », après « Statut », comme la liste des
  offres (les pays de `Country::options()`).
- **Mécanisme** : `PartnerTable`, `SelectFilter::make('country_id')`.
- **Portée** : back-office seulement ; test `PartnerResourceTest`.
- **Tranché par** : humain.
