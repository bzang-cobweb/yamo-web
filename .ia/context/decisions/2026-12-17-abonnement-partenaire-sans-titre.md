# `2026-12-17` — Formules d'un partenaire : sans titre dans le contenu

- **Type** : décision
- **Question posée** : « enlever le titre du formulaire dans formulaire abonnement » (humain, chat du 2026-12-17).
- **Décision** : le formulaire des formules d'un partenaire n'a plus de titre dans son contenu (le texte de sa pastille
  d'affichage) ; il commence par son texte, puis les formules. La barre garde « Abonnement » et le nom du partenaire ;
  ses pastilles sont sur sa page et sa page « Abonnement », sous le panneau.
- **Remplace** : la pastille en titre (décision 2026-12-17-abonnement-partenaire-titre-pastille).
- **Mécanisme** : `SubscriptionExtendForm::title()` (`null` pour un partenaire).
- **Portée** : serveur seulement ; tests `PartnerSpaceApiTest`, `SubscriptionTest`.
- **Tranché par** : humain.
