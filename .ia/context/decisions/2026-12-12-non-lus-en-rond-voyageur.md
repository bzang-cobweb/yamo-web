# `2026-12-12` — « Mes réservations » : les non lus en rond vert, plus en pastille de texte

Remplace (en partie) : 2026-11-22-reservations-non-lues.md — la forme du compteur.

- **Type** : décision
- **Question posée** : « la pastille x message non lu dans cards mes réservations se confond maintenant à un bouton
  comme laisser un avis » (humain, chat du 2026-12-12).
- **Décision** : la carte de « Mes réservations » sert `unread_count` (le nombre en rond vert, comme les cartes de
  l'hôte et de « Messages ») au lieu du compteur « 1 message non lu ». La carte ouvre toujours la page de la
  réservation, où est la discussion.
- **Motif** : la demande ; une pastille de texte en bas à droite ressemblait au bouton « Laisser un avis ».
- **Portée** : `BookingListing::item` ; serveur seulement.
- **Tranché par** : humain (constat) ; session (la forme, celle des autres cartes).
