# `2026-12-07` — Les notes d'un propriétaire à son voyageur : `guest_reviews`

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « la renommer guest_reviews si guest veut bien dire
  hote ? ». Réponse : « guest » est celui qui est reçu (le voyageur), « host » celui qui reçoit (le propriétaire). Le
  nom convient. Puis : « Oui, renomme tout ».
- **Ce qui est retenu** :
  - **La base** : la table `member_ratings` devient `guest_reviews`, et `bookings.rating_invited_at` devient
    `guest_review_invited_at`. La migration `2026_12_17_150000_rename_member_ratings_to_guest_reviews` le fait sans
    perte de données, renomme aussi les types des notifications déjà enregistrées, et a son retour arrière.
  - **Le code** :
    - `MemberRating` devient `GuestReview`, et `Booking::memberRating` devient `guestReview` ;
    - le droit `rateMember` devient `reviewGuest` ;
    - le formulaire `BookingRateMemberForm` (`offer.booking.rate-member`) devient `BookingReviewGuestForm`
      (`offer.booking.review-guest`) ;
    - la route `PUT /bookings/{booking}/member-rating` devient `/guest-review` (`guest-review.save`) ;
    - `MemberRatingRequest` devient `GuestReviewRequest` ;
    - les notifications `MemberRated` et `MemberRatingInvitation` deviennent `GuestReviewed` et
      `GuestReviewInvitation` ;
    - l'entrée de menu `rate_member` devient `review_guest`.
  - **Les textes et les tests** : les fichiers de textes `member_rating.php` deviennent `guest_review.php` (fr, en, de),
    et `MemberRatingApiTest` devient `GuestReviewApiTest`.
  - **À l'écran** : rien ne change, les libellés restent « Noter le membre » et « Note comme voyageur ».
- **Motif** : un nom qui dit ce qu'est la note. Un propriétaire est lui aussi membre.
- **Portée** : web seulement. Les décisions déjà écrites gardent les anciens noms.
- **Tranché par** : l'humain
