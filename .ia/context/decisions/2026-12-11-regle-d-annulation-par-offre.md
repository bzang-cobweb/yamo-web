Remplacée par : 2026-12-25-annulation-jusqu-a-la-veille.md

# `2026-12-11` — Une règle d'annulation par offre (souple, modérée, stricte)

Remplace (en partie) : 2026-12-02-annulation-48-heures.md

- **Type** : décision
- **Question posée** : point 10 des propositions pour « Mes offres », retenu par l'humain dans le chat le 2026-12-11
  (« tous les points en mode nuit excepte le 11 »).
- **Décision** : un attribut facultatif « Règle d'annulation » (`cancellation`) dans « Prix et disponibilité » (et
  « Prix » d'une vente, pour ses visites) : **souple** jusqu'à 24 heures avant, **modérée** jusqu'à 5 jours, **stricte**
  jusqu'à 14 jours, avant le début du jour de l'arrivée ou de la visite. Vide : le délai du back-office (48 h par
  défaut), comme avant. Il règle `Booking::isTooLateToCancel`, le refus d'annuler (« … à moins de 5 jours de
  l'arrivée ») et la note de « Réserver » (« Vous pourrez l'annuler jusqu'à 5 jours avant … »). Le délai se dit en
  heures jusqu'à 48, en jours au-delà. Montrée sur la fiche, dans les caractéristiques.
- **Motif** : la demande ; les trois paliers courants des plateformes, ramenés à la règle existante (un délai avant
  l'arrivée) : pas de remboursement à gérer, l'app n'encaisse rien.
- **Portée** : `Offer::CANCELLATION_POLICIES`, `Offer::cancelNoticeHours`, `Booking::cancelNoticeHours`,
  `Booking::noticeWording`, `BookingPolicy::cancel`, `OfferBookingForm::description`, `RentalDomain::attributes` et
  `formSteps` ; textes `offer::rental.cancellation*`, `offer::booking.form.cancel_rule_days`,
  `offer::booking.cancel_too_late_days`. Serveur seulement.
- **Corollaires** : changer la règle d'une offre vaut aussi pour ses réservations déjà acceptées (le délai se lit à
  l'annulation, pas à l'envoi).
- **Tranché par** : session de nuit (lecture retenue d'un point validé par l'humain).
