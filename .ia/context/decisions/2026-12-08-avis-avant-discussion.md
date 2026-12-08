# `2026-12-08` — Page d'une demande : le bloc « Votre avis » vient avant « Discussion »

Remplace (en partie) : 2026-12-08-discussion-en-dernier.md (« Discussion » n'est plus tout à fait en dernier)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « le bloc votre avis vient avant le bloc discusssion ».
- **Ce qui est retenu** : ordre des blocs de `booking.{id}` : adresse, hôte (ou membre), dates, prix, votre avis,
  discussion.
- **Motif** : la demande.
- **Portée** : web seulement (`BookingSpaceMenu::resolve`). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat)
