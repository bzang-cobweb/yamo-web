# Page d'une réservation : « Avis » de l'offre

- **Date** : 2026-12-18
- **Statut** : active
- **Tranché par** : demande de l'humain (v1), exécutée en mode nuit
- **Demande** : « Page réservation ajouter lien avis avec comme 2eme ligne la note et qui ouvre un panel avis avec
  sous-titre le titre de l'annonce et la liste des avis avec recherche mais sans filtres ».

## Décision

Ligne `offer_reviews`, « Avis », sa note en deuxième ligne (« 4,5 · 12 avis », « Aucun avis »), pour une offre qui
montre ses avis. Elle ouvre la liste `offer.booking.reviews` (les avis de l'offre, recherche, aucun filtre visible), le
titre de l'offre en sous-titre.

**Réserve** : l'app n'ouvre une liste en panneau que depuis le lien du haut d'une liste, pas depuis une ligne de page.
La liste s'ouvre donc en page. L'ouvrir en panneau demande de faire accepter à `ProfileMenuLinks` une ligne `list` +
`opens_in: sheet` (la capacité existe déjà pour les liens du haut) : changement d'app, à valider par l'humain.
