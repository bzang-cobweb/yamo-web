# `2026-12-17` — Formules d'un partenaire : de nouveau en panneau

- **Type** : décision
- **Question posée** : « ok avec la page abonnement, remettre le formulaire abonnement dans un panel » (humain, chat du
  2026-12-17).
- **Décision** : le lien « Abonnement » ouvre toujours la page « Abonnement » ; ses formules, elles, s'ouvrent de
  nouveau dans un panneau par-dessus la page (« Choisir un abonnement », « Prolonger l'abonnement », en bas de la page
  du partenaire comme de sa page « Abonnement »), et leur confirmation suit dans le même panneau (suite `next`).
- **Remplace** : les formules et leur confirmation en page (décision 2026-12-17-abonnement-partenaire-toujours-en-page,
  pour les formules seulement).
- **Mécanisme** : `PartnerSpaceMenu::plansSheet()` (`form`, `record`, `opens_in: sheet`) ;
  `SubscriptionConfirmationForm::link()` revient à `/profile/subscription.confirmation?record=…` (le lien qu'un panneau
  sait suivre). La route en page de l'app (`/profile/page/[form]` avec `record`, son sous-titre) reste, sans usage ici.
- **Portée** : serveur seulement ; tests `PartnerSpaceApiTest`, `SubscriptionTest`.
- **Tranché par** : humain.
