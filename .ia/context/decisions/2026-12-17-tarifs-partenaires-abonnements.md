# `2026-12-17` — « Espace partenaire » : « Tarifs » devient « Abonnements »

- **Type** : décision
- **Question posée** : « espace partenaire faut il garder le lien tarifs ? », réponse : le garder (seul endroit où l'on
  voit les prix avant d'avoir un partenaire) ; puis « alors renommer tarifs en abonnements », « ok garde le en page mais adapte le texte des abonnements » (humain, chat du
  2026-12-17).
- **Décision** : dans « Espace partenaire » du profil, le lien « Tarifs » s'appelle « Abonnements », et sa liste aussi ;
  sa deuxième ligne ne change pas ; elle reste une page. En tête de la liste, plus « Partenaires » ni « Un abonnement payé
  et validé pour être affiché. » : le texte des formules d'un partenaire (« Un abonnement permet d'afficher votre
  partenaire sur l'application pendant sa durée… »), comme « Packs » pour les offres. « Tarifs » des offres reste
  « Tarifs ».
- **Mécanisme** : texte `subscription.pricing.partner_menu` (fr, en, de), `PartnerServiceProvider`,
  `PartnerPricingListing::title()` et `headingFor()`.
- **Portée** : serveur seulement ; tests `MyPartnerApiTest`, `SubscriptionPricingTest`.
- **Tranché par** : humain.
