# `2026-12-16` — « Choisir un pack » : le nom de l'offre en sous-titre du panneau, sans adresse

- **Type** : décision
- **Question posée** : « formulaire choisir un pack : enlever l'adresse et déplacer le titre de l'offre comme sous-titre
  du panel » (humain, chat du 2026-12-16).
- **Décision** : le panneau « Choisir un pack » d'une offre a « Choisir un pack » en titre et le nom de l'offre dessous,
  dans sa barre, comme « Prendre un pack » ; le contenu n'a plus ni le nom de l'offre ni son adresse : la liste des
  packs directement. « Prolonger » d'un partenaire et d'un pack inchangés.
- **Remplace** : le nom de l'offre en tête du formulaire et son adresse dessous (« mettre l'adresse »).
- **Mécanisme** : `SubscriptionExtendForm` (`navigationSubtitle()`, `title()` et `subtitle()` à `null` pour une offre).
- **Portée** : serveur seulement ; test `PackPurchaseTest`.
- **Tranché par** : humain.
