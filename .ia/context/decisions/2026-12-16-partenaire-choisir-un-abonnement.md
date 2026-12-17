# `2026-12-16` — Page d'un partenaire : « Abonnement » ouvre « Choisir un abonnement » en panneau

- **Type** : décision
- **Question posée** : « page partenaire lien abonnement ouvre un panel avec comme titre choisir abonnement et
  sous-titre le nom du partenaire formulaire affiche un sélecteur des abonnements » (humain, chat du 2026-12-16).
- **Décision** : sur la page d'un partenaire, quand il peut prendre un abonnement (règle `extend` : affiché, dans ses
  derniers jours, fini ou sans dates, sans abonnement en attente, une formule proposée), le lien « Abonnement » ouvre
  le formulaire en panneau, même s'il a déjà un fil d'abonnement : « Choisir un abonnement » en titre du panneau, le nom
  du partenaire dessous (plus en titre du contenu, ni sous-titre) ; la note (« Plus affiché pour l'instant. ») et le
  texte du paiement restent ; les formules dans une liste à cocher, une seule, sans recherche, rien de coché (à la place
  des cartes). Sinon, inchangé : son fil d'abonnement, ou la page « Abonnement ». Le bouton du bas « Prolonger
  l'abonnement » ouvre le même formulaire. Les packs gardent leurs formules en cartes.
- **Remplace** : pour un partenaire, le fil d'abonnement avant les formules (décision
  2026-12-05-page-partenaire-abonnement-toujours) et les formules en cartes (décision 2026-12-04-abonnements-en-cartes).
- **Mécanisme** : `PartnerSpaceMenu` (`opens_in: sheet`), `SubscriptionExtendForm` (`navigationTitle`,
  `navigationSubtitle`, champ `multiselect` en liste), `SubscriptionService::planFor()` accepte la formule dans un
  tableau ; clé `subscription.form.choose_title` (fr, en, de).
- **Portée** : serveur seulement ; tests `SubscriptionTest`, `PartnerSpaceApiTest`.
- **Révision** (même jour) : « panneau choisir un abonnement renommer le titre par : Abonnement » : le titre du panneau
  est « Abonnement » (`subscription.form.choose_title`, fr, en, de) ; le bouton du bas garde « Choisir un abonnement ».
- **Tranché par** : humain.
