# « Paiement » d'un fil d'abonnement : le même panneau que sur la page

- **Date** : 2026-12-18
- **Statut** : active
- **Tranché par** : demande de l'humain (v1), exécutée en mode nuit
- **Demande** : « Fil messages lien paiement ouvre le même paiement que celui de la page du pack » ; de même pour un
  partenaire.

## Décision

Dans le menu ⋮ d'un fil d'abonnement d'un pack (pack d'un partenaire compris), « Paiement » porte le lien
`/profile/subscription.pack.payment?record={pack}` pour qui gère le pack (`manage`) : l'app ouvre ce formulaire (capacité
existante des entrées à lien), plus le panneau « Info » du fil. Les autres lecteurs gardent le panneau « Info ».
