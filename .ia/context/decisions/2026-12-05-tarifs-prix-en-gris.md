# `2026-12-05` — « Tarifs » : la durée d'abord, le prix dessous en gris

- **Type** : décision
- **Question posée** : « tarifs écrire la durée en gris », précisé : « Tarifs durée d'abord et prix après en gris ».
- **Ce qui est retenu** : chaque ligne de la page « Tarifs » a la durée en titre (« 3 mois », en gras) et le prix en sous-titre, en gris (« 13 500 FCFA », « Gratuit ») ; plus de prix en ligne mise en avant (`highlight`).
- **Motif** : demande de l'humain ; servi, aucune version de l'app.
- **Portée** : `SubscriptionPricingListing::item()`.
- **Corollaires** : `SubscriptionPricingTest` (titre, sous-titre, pas de `highlight`).
- **Tranché par** : humain, 2026-12-05
