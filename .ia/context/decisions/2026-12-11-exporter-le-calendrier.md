# `2026-12-11` — Exporter le calendrier d'une offre (.ics)

- **Type** : décision
- **Question posée** : point 9 des propositions pour « Mes offres », retenu par l'humain dans le chat le 2026-12-11
  (« tous les points en mode nuit excepte le 11 »).
- **Décision** : « Exporter le calendrier » dans le menu ⋮ de la page d'une offre, pour son propriétaire : un lien signé
  **sans échéance** (`/offers/{offer}/calendar.ics?lang=…&signature=…`) qui sert un fichier iCalendar avec ses
  réservations acceptées ou terminées (« Séjour réservé » de l'arrivée au départ, « Visite » le jour de la visite) et
  ses jours bloqués (« Indisponible »), depuis 30 jours. Aucun nom ni donnée du client.
- **Motif** : la demande ; un agenda (Apple, Google) ou une autre plateforme (Airbnb, Booking) suit un lien `.ics` et le
  relit régulièrement : il ne doit pas expirer. Sans donnée du client, le lien ne dit que des jours occupés.
- **Portée** : `OfferCalendarController`, `OfferLinks::calendar`, route web `offer.offers.calendar`, `OfferSpaceMenu` ;
  la mise en forme iCalendar partagée avec le calendrier d'une réservation dans `Support\Ics` (décision
  2026-12-10-calendrier-et-recu). Serveur seulement.
- **Corollaires** : le lien ne se révoque pas (pas de jeton à renouveler) ; à trancher de jour si besoin. Pas d'import
  dans l'autre sens (bloquer les jours réservés ailleurs).
- **Tranché par** : session de nuit (lecture retenue d'un point validé par l'humain).
