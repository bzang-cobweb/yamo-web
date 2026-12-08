Remplacée (en partie) par : 2026-12-08-modifier-par-le-bloc-dates.md

# `2026-12-08` — Le bloc « Dates » ouvre « Modifier » tant que la demande est en attente

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « mettre le lien sur le bloc dates qui permet de modifier
  une réservation ».
- **Ce qui est retenu** : sur la page d'une demande vue par le membre qui l'a faite, tant qu'elle attend une réponse
  (`isAwaitingAnswer`), le bloc « Dates » ouvre le formulaire « Modifier » (`offer.booking.edit`) dans un panneau à sa
  hauteur. Ensuite, ou chez le propriétaire, une simple ligne. Le bouton « Modifier » du bas reste.
- **Motif** : la demande.
- **Portée** : web (`BookingSpaceMenu::lines`). L'app ouvre déjà un bloc de formulaire en panneau
  (décision 2026-12-08-bloc-avis-toujours).
- **Tranché par** : l'humain (demande dans le chat)
