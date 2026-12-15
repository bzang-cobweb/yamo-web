# `2026-12-15` — Page d'une offre : « Prochaine : 20 déc. » sous « Calendrier » et « Réservations »

- **Type** : décision
- **Question posée** : quand « Calendrier » et « Réservations » de la page d'une offre ont-ils une deuxième ligne ; puis,
  à la proposition de montrer la prochaine réservation quand il n'y a rien d'autre, « oui, pour les deux liens »
  (humain, chat du 2026-12-15).
- **Décision** : la deuxième ligne de ces deux liens reste « x en attente · y en cours » (décision
  2026-12-12-en-attente-en-cours) quand il y en a. Sinon, s'il y a une réservation acceptée à venir, le début de la
  prochaine : « Prochaine : 20 déc. » (l'année seulement si ce n'est pas celle-ci). Sinon, pas de deuxième ligne. Pas
  de compte « à venir » : la ligne signale ce qui demande une action ou se passe aujourd'hui.
- **Motif** : une ligne vide ne disait pas si l'offre avait des réservations à venir.
- **Portée** : serveur seulement — `OfferSpaceMenu::nextBookingLine`, clé `offer::offer.space.next_booking` (fr, en,
  de), `OfferSpaceApiTest`. Les cartes de « Mes offres » ne changent pas.
- **Tranché par** : humain.
