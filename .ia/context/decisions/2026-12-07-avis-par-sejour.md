# `2026-12-07` — Un avis par séjour, comme sur les plateformes de location

Remplace (en partie) : 2026-11-19-contrat-avis-offres (« un seul avis par membre et par offre »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 :
  - « j'ai ceci dans votre avis profile/offer.review?record=xxx avec xxx=offer_id ». Constat : un avis sur un logement
    n'était pas rattaché à une réservation (un avis par membre et par logement) ;
  - réponse à la proposition de le rattacher au séjour : « faire ce qui est l'usage habituel des plateformes de
    location ».
- **Ce qui est retenu** :
  - **La base.** La migration `2026_12_17_160000_add_booking_to_offer_reviews` ajoute `offer_reviews.booking_id`
    (unique, vide pour les avis d'avant, gardé si la réservation est supprimée) et retire l'unicité membre et
    logement. Son retour arrière est refusé s'il y a deux avis d'un membre sur un même logement.
  - **Un avis par séjour terminé.** Deux séjours au même logement donnent deux avis. La note du logement est la
    moyenne de tous ses avis.
  - **Le formulaire** `offer.review` s'ouvre sur la réservation (`?record=<booking_id>`) depuis l'invitation, le menu
    de la demande et la fiche (le séjour à noter). Il envoie à la nouvelle route `PUT /api/v1/bookings/{booking}/review`
    (droit `BookingPolicy::review`) :
    - pas sa demande ou logement non visible : 404 ;
    - vente, séjour non terminé ou avis figé : 403.
  - **L'ancienne route** `PUT /offers/{offer}/review` reste : elle enregistre l'avis sur le séjour à noter
    (`Offer::reviewableStay()`, le plus récent dont l'avis manque ou reste modifiable).
  - **La fiche** montre son avis le plus récent. « Retirer mon avis » retire celui-là.
  - **L'invitation, le bouton « Inviter à donner un avis » et l'encadré de la demande** se rapportent à l'avis de ce
    séjour.
- **Motif** : l'usage des plateformes de location, et la cohérence avec `guest_reviews` (une note par séjour).
- **Décidé seul** :
  - L'ancienne route d'envoi est gardée pour ne rien casser.
  - Les avis existants restent, sans réservation.
  - En démo, l'avis du séjour plus ancien d'Awa est rattaché à son séjour, et l'avis d'avant le reset est retiré.
- **Portée** : web (migration, `OfferReview`, `Booking::offerReview`, `Offer::reviewableStay`, `OfferPolicy::review`,
  `BookingPolicy::review`, `OfferReviewForm`, `OfferReviewController`, routes, `OfferDetailResource`,
  `BookingThreadDetailsService`, `BookingReviewInvitation`, `InviteReviewsCommand`, `DemoSeeder`, tests). Rien dans
  l'app : liens et envois sont servis.
- **Tranché par** : l'humain
