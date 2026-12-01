# `2026-12-01` — Le formulaire posé par-dessus une liste monte et redescend comme un panneau

- **Type** : décision
- **Complète** : 2026-12-01-formulaire-par-dessus-la-liste.md
- **Question posée** : l'humain, dans le chat, le 2026-12-01 : « quand je clique créer une liste c'est normal de ne
  pas avoir l'animation ? » ; explication (une couche, pas une fenêtre iOS, n'a pas d'animation à elle) et
  proposition ; réponse : « oui, ajoute l'animation ».
- **Ce qui est retenu** : `SheetLayer` monte du bas, fond compris, comme un `Modal` (`slide`), en 300 ms ; avec
  `visible` faux, il cesse de recevoir les touchers, redescend, puis appelle `onHidden`. `FormSheet` (`inline`) garde
  le dernier formulaire le temps de la descente. Fermer les deux panneaux d'un coup (suite `close`) : c'est la fenêtre
  de la liste qui descend, le formulaire dedans.
- **Motif** : la demande.
- **Portée** : app (`BottomSheet` `SheetLayer`, `FormSheet`, tests de `BottomSheet` et `ListSheet`).
- **Tranché par** : l'humain (accord dans le chat)
