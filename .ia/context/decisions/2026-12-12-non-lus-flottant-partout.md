# `2026-12-12` — Le rond vert des non lus flotte sur toutes les cartes

Remplace (en partie) : 2026-11-22-demandes-pastille-nombre-message.md — sa place à droite du message.

- **Type** : décision
- **Question posée** : « le petit rond vert doit être flottant partout » (humain, chat du 2026-12-12) ; changement de
  l'app demandé par l'humain.
- **Décision** : dans l'app, le rond vert `unread_count` ne se met plus sur la ligne du message :
  - carte sans photo en tête (réservations reçues, messages…) : en haut à droite de la carte, comme avant pour
    « Messages » ;
  - carte à photo en tête (« Mes réservations ») : en bas à droite de la photo — les coins du haut portent le statut,
    le cœur ou le menu.
- **Motif** : la demande ; une seule place lisible, sans chevaucher le statut.
- **Portée** : app (dépôt mobile) — `ListItemCard`, `ItemPicture` (prop `badge`), tests `ProfileListScreen.test.tsx`.
- **Tranché par** : humain ; session (le coin bas droit sur une photo).
