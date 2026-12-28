# `2026-12-28` — Un maximum de voyageurs par annonce, facultatif

- **Type** : décision
- **Demande de l'humain** : « Préparer le contrat », « pas obligatoire », « Valider le contrat » (chat du 2026-12-28).
- **Décision** : une location meublée peut dire « Voyageurs maximum » (1 à 20, enfants compris). La page de l'annonce et « Réserver » le disent ;
  au-delà, « Continuer » et l'envoi refusent. Vide : rien n'est dit, la limite reste 20.
- **Motif** : un studio pouvait être demandé pour 20 personnes.
- **Portée** : `RentalDomain` (`max_guests`, dans `details` ; `agreedAttributes()`), `OfferBookingForm::maxGuests()`. Serveur seulement.
- **Corollaires** : le maximum de l'envoi reste celui de la réservation (« Modifier »), comme les montants et l'annulation, même si l'annonce
  change ensuite.
- **Tranché par** : l'humain.
