# Page d'une réservation : « Avis » de l'offre

- **Date** : 2026-12-18
- **Statut** : retirée le 2026-12-18 (« enlever le lien avis sur une réservation mais garder la possibilité d'ouvrir une
  liste sur panel »)
- **Tranché par** : demande de l'humain (v1), exécutée en mode nuit
- **Demande** : « Page réservation ajouter lien avis avec comme 2eme ligne la note et qui ouvre un panel avis avec
  sous-titre le titre de l'annonce et la liste des avis avec recherche mais sans filtres ».

## Décision

Ligne `offer_reviews`, « Avis », sa note en deuxième ligne (« 4,5 · 12 avis », « Aucun avis »), pour une offre qui
montre ses avis. Elle ouvre la liste `offer.booking.reviews` (les avis de l'offre, recherche, aucun filtre visible), le
titre de l'offre en sous-titre.

**Levée le 2026-12-18 (accord de l'humain)** : la ligne sert `opens_in: sheet` ; l'app (`ProfileMenuLinks`) ouvre une
ligne `list` + `opens_in: sheet` dans `ListSheet`, qui montre aussi le sous-titre servi de la liste.

**Retrait (2026-12-18)** : la ligne « Avis » et la liste `offer.booking.reviews` sont retirées. L'app garde la capacité :
une ligne de page `list` + `opens_in: sheet` s'ouvre dans `ListSheet`, avec le sous-titre servi de la liste.
