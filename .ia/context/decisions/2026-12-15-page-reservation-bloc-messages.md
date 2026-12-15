# `2026-12-15` — Page d'une réservation : bloc « Messages » après « Prix »

- **Type** : décision
- **Question posée** : « ajouter un bloc messages dans page réservation après le bloc prix » (humain, chat du 2026-12-15).
- **Décision** : sur la page d'une réservation (`booking.{id}`), juste après le bloc « Prix » (à la fin des blocs de la
  demande s'il n'y a pas de prix), un bloc « Messages » avec son icône, vers la conversation de la demande, « 2 messages
  non lus » en deuxième ligne quand il y en a, comme sur la page d'une offre ou d'un pack. Sans conversation, la ligne
  « Discussion » qui le dit prend cette place. L'icône de la barre du haut (décision 2026-12-08-discussion-dans-la-barre)
  reste.
- **Motif** : la demande.
- **Portée** : serveur seulement — `BookingSpaceMenu`, `BookingThreadTest`.
- **Tranché par** : humain.
