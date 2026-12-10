Remplace (en partie) : 2026-12-10-vue-aujourd-hui-hote.md, 2026-12-10-periodes-par-date.md

# `2026-12-10` — « Aujourd'hui » · « À venir » · « Passées », sans « À répondre »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « est-ce qu'il ne faut mettre aujourd'hui, à venir et
  passées ? », « pourquoi à répondre », puis « oui retire à répondre et ajoute aujourd'hui et gardes x arrivée x départ et
  x en cours ».
- **Décision** :
  - « Mes réservations » et « Réservations reçues » : trois périodes, par date seulement, sans chevauchement —
    « Aujourd'hui » (la réservation couvre ce jour, de l'arrivée au départ compris ; une visite, de sa première à sa
    dernière date), « À venir » (elle commence après aujourd'hui), « Passées » (elle est finie).
  - La liste s'ouvre sur « Aujourd'hui » s'il s'y passe quelque chose, sinon sur « À venir ».
  - Plus de « À répondre » : c'était un statut, pas une période. Le filtre « Statut » (les six statuts) le remplace.
  - Le lien « Réservations reçues » de « Mon espace », quand des réservations attendent une réponse, ouvre « À venir »
    filtrée sur « En attente ».
  - Le résumé du jour de l'hôte reste sous le titre : « Aujourd'hui : 1 arrivée · 1 départ · 1 en cours ».
- **Motif** : le temps dans les boutons, le statut dans les filtres ; l'hôte arrive quand même sur ce qu'il a à faire.
- **Portée** : serveur seulement (`Booking::PERIODS` et `scopeInPeriod`, `BookingFilters::period`, `FiltersBookings`,
  `ReceivedBookingListing`, `OfferServiceProvider` ; textes `period_today` ajouté, `period_answer` retiré).
- **Corollaires** : une demande en attente qui commence aujourd'hui est sous « Aujourd'hui », pas dans le lien filtré
  (« À venir », « En attente »).
- **Tranché par** : l'humain.
