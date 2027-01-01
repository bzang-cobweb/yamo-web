Remplace : 2027-01-01-fiche-avis-du-sejour-a-noter.md, 2026-11-20-boutons-avis-fiche.md

# `2027-01-01` — Son avis se donne, se modifie et se supprime depuis la réservation, plus depuis l'annonce

- **Type** : décision
- **Demande de l'humain** : « donner/modifier votre avis doit-il rester sur l'annonce ou sur la réservation ? que font les autres app ? », puis « Réservation seulement ».
- **Ce qui est retenu** : l'annonce montre les avis, à lire seulement : plus de « Donner votre avis », « Modifier votre avis », « Supprimer votre avis », ni « Connectez-vous pour donner votre avis ». Dans la réservation, le bloc « Votre avis » garde « donner » et « modifier », et gagne « Supprimer » sous le commentaire ; le délai passé, il est sous l'avis à lire. Même règle qu'avant : tant que l'annonceur n'a pas donné le sien.
- **Motif** : un avis porte sur un séjour. Avec deux séjours dans le même logement, l'annonce ne pouvait pas dire de quel avis elle parlait. Airbnb et Vrbo le font donner depuis le voyage.
- **Corollaires** : les routes `PUT` et `DELETE offers/{offer}/review` n'existent plus ; `DELETE bookings/{booking}/review` les remplace. `mine`, `can_review`, `write` et `delete` ne sont plus servis avec les avis d'une annonce : publier l'app et le serveur ensemble.
- **Portée** : `BookingPolicy::deleteReview()`, `ReviewPanel::deleteAction()`, `OfferReviewForm`, `ReviewShowForm`, `OfferDetailResource` ; app : `OfferReviews`, `OfferDetailScreen`.
- **Tranché par** : l'humain.
