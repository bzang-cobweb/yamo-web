# `2026-12-10` — Accepter : les réservations en conflit avec les dates de l'en-tête

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « accepter une réservation les dates en conflit
  utilisent le même format de dates que celle sous le titre de l'offre ».
- **Décision** : dans « Accepter », les cases des réservations en conflit (et des autres visites du jour) disent le
  client, puis « Séjour du 1 déc. 2026 au 4 déc. 2026 » / « Visite le 11 déc. 2026 », comme sous le titre de l'offre en
  tête ; plus « Séjour · du … ».
- **Motif** : la demande ; un seul format de dates dans le panneau.
- **Portée** : serveur seulement (`BookingAcceptForm`, `Booking::threadSubtitle`).
- **Tranché par** : l'humain.
