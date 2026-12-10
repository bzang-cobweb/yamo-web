Remplace (en partie) : 2026-11-21-reservations-periode-dates.md, 2026-11-26-reservations-filtres-en-puces.md

# `2026-12-10` — La période en haut de « Mes réservations » et « Demandes reçues »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : déplacer le filtre période de « Mes réservations » en
  premier filtre au niveau de la liste, comme la vue de « Avis ». Puis : « enlève en cours et les réservations du jour
  vont dans À venir », et « pas besoin de toutes, on ouvre sur à venir ».
- **Décision** :
  - La période sort de « Filtres » et passe en boutons au-dessus de la recherche, en premier : « À venir » · « Passées »,
    un seul choix, ouvert sur « À venir ». Les mêmes boutons sur « Demandes reçues » de l'annonceur.
  - « En cours » disparaît. « À venir » comprend toute demande pas encore finie : à venir, du jour, en cours, le jour du
    départ compris. « Passées » : finie avant aujourd'hui. Toujours d'après les dates seulement, quel que soit le statut.
  - Il n'y a plus de « Toutes » : on passe d'une période à l'autre.
- **Motif** : la demande ; c'est le premier tri qu'on fait sur ses réservations, comme sur Airbnb ou Booking.
- **Portée** : serveur seulement (`BookingFilters::period`, `Booking::PERIODS` et `scopeInPeriod`, `FiltersBookings`,
  `ReceivedBookingListing`). Textes : `period_ongoing` retiré.
- **Corollaires** :
  - Ouverte sans filtre, la liste ne montre que « À venir » : une réservation terminée ou une demande expirée se trouve
    sous « Passées ».
  - « Avis » de la page d'une offre (même liste, filtre caché `reviews`) ignore la période : ses séjours terminés
    restent listés.
  - Une période envoyée en liste (`filter[period][]=`, l'ancien format des puces) est ignorée : la liste montre alors
    tout. Aucun lien servi ne l'envoie ainsi.
- **Tranché par** : l'humain.
