# `2026-12-08` — Page d'une demande : les boutons du bas ouvrent leur formulaire dans un panneau

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « annuler ouvre un panel avec la hauteur adaptée ». Le
  changement de l'app a été proposé pour tous les boutons du bas de la page. L'humain a ensuite redemandé : « formulaire
  annuler s'ouvre dans un panel avec une hauteur adaptée », pris comme son accord.
- **Ce qui est retenu** :
  - **Serveur.** Les boutons du bas de la page d'une demande et de sa page courte servent `opens_in: 'sheet'` :
    « Accepter », « Refuser », « Modifier », « Annuler », « Laisser / Modifier votre avis » (`BookingSpaceMenu`).
  - **App.** Un bouton du bas d'un sous-menu servi `opens_in: 'sheet'` ouvre son formulaire dans un panneau
    (`FormSheet`) à la hauteur qu'il sert, au lieu de sa page en modale. Une fois envoyé, le panneau se ferme, le
    message s'affiche, et la page se recharge (`ProfileSubMenuScreen`, `useServedEntry`).
  - **Les autres boutons** s'ouvrent comme avant.
- **Motif** : la demande.
- **Portée** : web (`BookingSpaceMenu`, `BookingThreadTest`) ; app (types, `ProfileSubMenuScreen`, son test).
- **Tranché par** : l'humain
