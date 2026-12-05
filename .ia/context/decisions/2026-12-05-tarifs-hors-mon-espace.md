# `2026-12-05` — Plus de « Tarifs » dans « Mon espace »

Remplace : 2026-12-04-page-tarifs.md (en partie : le lien et le groupe « Abonnements » de « Mon espace »)

- **Type** : décision
- **Question posée** : « Mon espace -> tarifs est-ce que j'en ai encore besoin vu que j'ai le lien tarifs dans mes offres et mes partenaires ? », puis « Yes, remove it ».
- **Ce qui est retenu** : le lien « Tarifs » et son groupe « Abonnements » quittent « Mon espace ». La page reste ouverte par « Tarifs » du menu ⋮ de « Mes offres » et de « Mes partenaires », avec sa barre du bas « Offres » / « Partenaires ».
- **Motif** : doublon ; la même page, déjà accessible depuis deux pages ouvertes à tous.
- **Portée** : `SubscriptionServiceProvider` (plus de `addGroup` / `addList`), `SubscriptionPricingListing::first()` retirée, clé `subscription::subscription.pricing.group` retirée (fr, en, de). Servi : aucune version de l'app.
- **Corollaires** : `SubscriptionPricingTest::test_my_space_no_longer_links_to_the_pricing`, `OfferApiTest` (les clés de « Mon espace »).
- **Tranché par** : humain, 2026-12-05
