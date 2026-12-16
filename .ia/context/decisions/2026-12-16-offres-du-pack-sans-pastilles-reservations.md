# `2026-12-16` — « Offres du pack » : cartes sans les pastilles des réservations ni la ligne note, vues, favoris

- **Type** : décision
- **Question posée** : « pack offres cards enlever les pastilles à la dernière ligne », puis « enlever aussi la ligne des
  favoris, vues, ... » (humain, chat du 2026-12-16).
- **Décision** : les cartes de « Offres du pack » n'ont plus, en bas, les pastilles des réservations (« 2 en attente »,
  « 1 en cours ») ; elles restent sur la page de l'offre (liens « Calendrier » et « Réservations ») et sur les cartes de
  « Mes offres ». Ni la ligne de la note, des vues et des favoris : elle reste sur « Mes offres » et dans les
  statistiques de l'offre.
- **Mécanisme** : `OfferListing::card(bookingCounters: false, stats: false)` depuis `OfferPackListing::item()`.
- **Portée** : serveur seulement ; test `MyPacksTest`.
- **Tranché par** : humain.
