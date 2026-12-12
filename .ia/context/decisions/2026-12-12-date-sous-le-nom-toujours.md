# `2026-12-12` — Une date sous le nom sur toutes les cartes de réservations reçues

- **Type** : décision
- **Question posée** : « pourquoi cards réservations depuis detail d'une offre n'affiche pas la date sous le nom ? …
  ça doit être les mêmes » (humain, chat du 2026-12-12).
- **Constat** : les cartes de « Réservations » de la page d'une offre et de « Réservations reçues » sont identiques,
  dans les trois périodes (comparées carte par carte sur MariaDB). La date sous le nom est celle du dernier message du
  fil ; une réservation sans fil (15 sur 54 en local, données de démonstration) n'en avait aucune, dans les deux listes.
- **Décision** : sans fil, la carte prend la date de la réservation (sa création). Avec un fil, toujours la date de son
  dernier message.
- **Motif** : la demande ; le bloc du membre a toujours sa date, comme partout.
- **Portée** : `ReceivedBookingListing::item` (et donc `offer.space.bookings` et les cartes du calendrier, qui posent
  déjà la date de la réservation).
- **Tranché par** : humain (constat) ; session (la date de repli).
