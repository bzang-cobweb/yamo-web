# `2026-12-07` — La page d'une notification « Avis » : le menu « Info » avec le détail de la réservation

Remplace (en partie) : 2026-12-07-avis-sans-sous-titre-ni-menu.md (le menu ⋮ retiré)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « detail avis ajouter un menu info avec le détail de
  la réservation ».
- **Ce qui est retenu** :
  - **Le menu ⋮ revient** sur la page d'une invitation d'avis, avec « Info » seulement. Le sous-titre reste retiré.
  - **« Info » affiche les lignes de sa réservation**, celles de la page de la demande pour le lecteur (`info_lines`) :
    offre, arrivée, départ, adresse, membre (pour le propriétaire), coordonnées, personnes, durée, prix, caution,
    total.
  - **`review_booking_id`.** Les invitations (`BookingReviewInvitation`, `GuestReviewInvitation`) enregistrent leur
    réservation dans `review_booking_id`, pas dans `booking_id`, qui ferait ouvrir la carte de la demande sur
    l'invitation.
  - **Le listener `AddBookingToReviewNotification`** calcule ces lignes avec `BookingThreadDetailsService`.
  - **`NotificationResource`** déclenche désormais `NotificationThreadSerializing` aussi pour une notification sans
    fil (fil vide). Son module la complète par son type.
- **Motif** : la demande. Retrouver la réservation depuis la notification d'avis.
- **Portée** :
  - Web : `NotificationResource`, `OfferNotificationFilter` (plus de `page_menu: false`), les deux invitations, le
    listener, `EventServiceProvider` d'Offer, les tests.
  - Rien dans l'app : elle affiche déjà « Info » et ses lignes.
  - Les invitations déjà envoyées sans `review_booking_id` n'ont pas de lignes. La base locale a été réinitialisée.
- **Tranché par** : l'humain
