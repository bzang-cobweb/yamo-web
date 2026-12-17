# `2026-12-17` — Formules d'un partenaire : la pastille en titre, son nom sous la barre

- **Type** : décision
- **Question posée** : « reste le nom du partenaire en sous-titre et reprendre le texte de la pastille en titre du
  formulaire » (humain, chat du 2026-12-17).
- **Décision** : le formulaire des formules d'un partenaire, ouvert en page, garde « Abonnement » en titre de barre et le
  nom du partenaire dessous ; dans le contenu, son titre est le texte de sa pastille d'affichage (« Expiré le 8 déc.
  2026 », « Pas affiché », « Affiché jusqu'au … »), au-dessus du texte et des formules.
- **Remplace** : pas de titre dans le contenu (décision 2026-12-16-partenaire-choisir-un-abonnement).
- **Mécanisme** : serveur — `SubscriptionExtendForm::title()` (`displayTag()` du partenaire). App — `ProfileFormScreen`
  passe `navigation_subtitle` à la barre d'une page (le panneau l'affichait déjà) ; changement d'app compris dans la
  nouvelle version déjà nécessaire (décision 2026-12-17-abonnement-partenaire-toujours-en-page).
- **Portée** : serveur et app ; tests `PartnerSpaceApiTest`, `SubscriptionTest`.
- **Tranché par** : humain.
