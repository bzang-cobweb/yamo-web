Remplacée (en partie) par : 2026-12-25-pas-de-reservation-le-jour-meme.md

# `2026-12-11` — Durée minimum d'un séjour et délai de prévenance

- **Type** : décision
- **Question posée** : points 4 et 5 des propositions pour « Mes offres », retenus par l'humain dans le chat le
  2026-12-11 (« tous les points en mode nuit excepte le 11 »).
- **Décision** : deux attributs facultatifs d'un meublé, dans l'étape « Prix et disponibilité », en jours : « Durée
  minimum d'un séjour » (`min_days`, 1 à 365, vide = 1) et « Délai de prévenance » (`notice_days`, 0 à 60, vide = 0).
  Dans « Réserver » (et « Modifier » une réservation, qui reprend ses champs) : la grille commence à la première arrivée
  possible (aujourd'hui + prévenance) et au premier départ (+ durée minimum) ; les deux règles en aide sous l'arrivée et
  le départ ; vérifiées à l'envoi (« Réservez au moins 2 jours à l'avance. », « Séjour de 3 jours au moins. »). Sur la
  fiche, dans les caractéristiques, quand elles sont posées (« 3 jours », « 1 jour »).
- **Motif** : la demande ; les règles d'Airbnb et de Booking. Les visites et les locations non meublées ne sont pas
  concernées (elles ne se réservent pas par séjour).
- **Portée** : `RentalDomain::attributes`, `formSteps`, `adjustFacts` ; `OfferBookingForm::stayFields` (règles
  `notBefore`, `atLeastDays`) ; textes `offer::rental.*days*`, `offer::booking.form.min_days|notice_days`. Serveur
  seulement.
- **Corollaires** : les réservations déjà envoyées ne sont pas revérifiées. La prévenance se compte en jours du pays de
  l'offre, comme « aujourd'hui » dans « Réserver » (décision 2026-11-25-fuseau-par-pays).
- **Tranché par** : session de nuit (lecture retenue d'un point validé par l'humain).
