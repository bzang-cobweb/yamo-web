# `2026-12-08` — Un avis tient à son séjour : `offer_reviews` sans `offer_id`, `guest_reviews` avec son seul auteur

Complète : 2026-12-07-avis-par-sejour.md, 2026-12-07-guest-reviews.md

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « offer_reviews on n'a pas besoin du champ offer_id on
  l'a à travers booking_id », puis, aux avis sans séjour : « Rattacher, sinon supprimer » ; « pareil avec
  guest_reviews », précisé : « garder author_id et le renommer en user_id ».
- **Ce qui est retenu** :
  - `offer_reviews` : `booking_id` obligatoire, supprimer le séjour supprime l'avis ; `offer_id` disparaît. L'offre se
    lit par le séjour (`Offer::reviews()` passe par `bookings`, `OfferReview::offer()` aussi). `user_id` reste
    l'auteur.
  - Les avis sans séjour : rattachés au dernier séjour terminé de leur auteur sur l'offre qui n'a pas encore d'avis ;
    sinon supprimés, et la note des offres recalculée. En local : 17 avis, 2 restent ; « reset booking » remet ceux de
    la démo.
  - `guest_reviews` : le voyageur noté se lit par le séjour, l'ancien `user_id` disparaît ; `author_id` (le
    propriétaire qui note) devient `user_id`. Dans les deux tables, `user_id` est l'auteur.
  - Démo : chaque avis des visiteurs a son séjour terminé, posé sans notification (`DemoSeeder::reviewedStay`) ;
    « reset booking » recalcule les notes des offres.
- **Motif** : la demande ; une seule source pour l'offre et le voyageur.
- **Portée** : web (migrations `2026_12_18_100000`, `2026_12_18_110000`, réversibles sauf les avis supprimés ;
  `Offer`, `OfferReview`, `GuestReview`, requêtes des avis préfixées `offer_reviews.` ; `MemberProfile`,
  `OfferReviewListing`, contrôleurs, `GuestReviewed`, `DemoSeeder`, `ResetBookingsCommand`, factory, tests). Rien
  dans l'app.
- **Corollaires** : la démo compte 48 demandes (15 séjours d'avis en plus). Migrations à jouer en production avec les
  autres en attente.
- **Tranché par** : l'humain (demandes dans le chat)
