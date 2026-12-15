# `2026-12-15` — Calendrier de « Mes offres » : l'adresse à la place du titre composé sur les cartes

- **Type** : décision
- **Question posée** : « mes offres page calendrier cards ajouter l'adresse », puis « mes offres page calendrier cards
  enlever le titre composé » (humain, chat du 2026-12-15).
- **Décision** : sous le titre de la carte d'une offre un jour donné, son adresse seule (`Offer::addressLine`, la même que
  les cartes de « Mes offres ») ; plus de titre composé (« Location meublée · Studio · Douala »). Sans adresse, rien.
- **Motif** : la demande.
- **Portée** : serveur seulement — `OfferCalendar::overviewDay` (le sous-titre servi), `OfferCalendarApiTest`. Le
  calendrier d'une seule offre garde son titre composé dans l'en-tête.
- **Tranché par** : humain.
