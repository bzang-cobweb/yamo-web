Remplacée (en partie) par : 2026-12-10-avis-panneau-reservation.md

# `2026-12-07` — Le panneau titré du membre, le formulaire de « Demande de séjour / de visite »

Remplace (en partie) : 2026-12-07-formulaires-demande-membre-dates.md (le membre en titre du formulaire)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « mettre le membre comme titre du panel et demande de
  visite ou demande de séjour comme titre du formulaire ».
- **Ce qui est retenu** : pour `offer.booking.accept`, `offer.booking.refuse` et `offer.booking.review-guest` :
  - **la barre du panneau** (`navigation_title`) est le nom affiché du membre ; sans membre, l'ancien titre
    (« Accepter la demande »…) ;
  - **le titre du formulaire** est « Demande de séjour » ou « Demande de visite », selon la demande ;
  - **le sous-titre** reste les dates (« du 17 déc. 2026 au 20 déc. 2026 »).
- **Motif** : la demande.
- **Portée** : web (les trois formulaires, `BookingApiTest`, `BookingAvailabilityTest`, `GuestReviewApiTest`,
  `OfferCalendarApiTest`). Rien dans l'app.
- **Tranché par** : l'humain
