# `2026-12-08` — Page d'une demande, côté membre : pas de menu ⋮

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « enlever le menu dans détail réservation membre ».
- **Ce qui est retenu** : sur `booking.{id}` vue par le membre qui a fait la demande, plus de menu ⋮ (il ne contenait
  que « Voir l'annonce », déjà dans l'en-tête par « Voir l'offre »). Le propriétaire garde le sien (« Voir l'annonce »,
  « Inviter à donner un avis »).
- **Motif** : la demande.
- **Portée** : web seulement (`BookingSpaceMenu::actions`). Rien dans l'app : un menu vide n'affiche pas de ⋮.
- **Tranché par** : l'humain (demande dans le chat)
