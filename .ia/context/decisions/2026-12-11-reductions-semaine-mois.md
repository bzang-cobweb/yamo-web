# `2026-12-11` — Réductions à la semaine et au mois d'un séjour

- **Type** : décision
- **Question posée** : point 6 des propositions pour « Mes offres », retenu par l'humain dans le chat le 2026-12-11
  (« tous les points en mode nuit excepte le 11 »).
- **Décision** : deux attributs facultatifs d'un meublé, dans « Prix et disponibilité », en pour cent (0 à 90) :
  « Réduction à la semaine » (séjour de 7 jours et plus) et « Réduction au mois » (28 jours et plus ; à défaut, celle de
  la semaine vaut). La réduction se déduit du total à l'envoi et à la modification d'un séjour, et se fige dans la
  réservation (colonne `bookings.discount`, migration additive) ; ligne « Réduction : −7 000 FCFA » sur la page de la
  réservation et le reçu ; « Réduction : 10 % dès 7 jours, 20 % dès 28 jours. » sous le départ dans « Réserver » ;
  sur la fiche, dans les caractéristiques, quand elles sont posées.
- **Motif** : la demande ; les paliers d'Airbnb (semaine, mois).
- **Portée** : `StayPricing` (`discountPercent`, `quote`), `BookingService::request` et `update`, `BookingResource::stay`,
  `OfferBookingForm::discountHelp`, `RentalDomain::attributes`, `formSteps`, `adjustFacts` ; textes
  `offer::rental.*_discount*`, `offer::booking.lines.discount`, `offer::booking.form.discount*`. Serveur seulement.
- **Corollaires** : les réservations d'avant gardent leur total (sans réduction).
- **Tranché par** : session de nuit (lecture retenue d'un point validé par l'humain).
