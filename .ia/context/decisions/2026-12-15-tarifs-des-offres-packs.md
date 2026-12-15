# `2026-12-15` — « Tarifs » des offres s'intitule « Packs »

- **Type** : décision
- **Question posée** : « renommer titre tarifs par packs » (humain, chat du 2026-12-15).
- **Décision** : la page des abonnements des offres a pour titre « Packs » (« Pakete » en allemand), qu'elle soit
  ouverte depuis l'espace annonceur ou depuis le lien « Pack » de la page d'une offre (le titre de l'offre dessous,
  décision 2026-12-15-page-offre-titres-des-pages). Celle des partenaires garde « Tarifs ». Le lien de l'espace annonceur
  devient aussi « Packs » (« aussi le lien ») ; celui de l'espace partenaire garde « Tarifs » (`pricing.menu`).
- **Mécanisme** : `OfferPricingListing::title()` et le lien `offer_pricing` (`OfferServiceProvider`), clé `subscription::subscription.pricing.offer_title` (fr, en, de) ;
  `SubscriptionPricingListing` et sa clé `pricing.title` restent pour les partenaires.
- **Portée** : serveur seulement ; tests `SubscriptionPricingTest`, `OfferSpaceApiTest`, `OfferApiTest`.
- **Tranché par** : humain.
