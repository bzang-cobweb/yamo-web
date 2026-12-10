# `2026-12-10` — Accepter une réservation : comme refuser

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « pour le formulaire accepter une réservation, comme pour
  refuser mais avec accepter la visite/le séjour ».
- **Décision** : barre « Accepter la visite » / « Accepter le séjour » ; en tête, le client (photo, nom), l'offre et les
  dates dessous ; plus de titre à part ; bouton « Confirmer » (pas rouge : ce n'est pas destructif). Le message reste
  facultatif, les cases des réservations en conflit et des autres visites du jour ne changent pas.
- **Motif** : la demande ; comme « Refuser » (décision 2026-12-10-refuser-visite-titre).
- **Portée** : serveur seulement (`BookingAcceptForm`, textes `booking.profile.accept_panel` et `accept_confirm`).
- **Tranché par** : l'humain.
