# `2026-12-07` — La page d'une notification « Avis » : ni sous-titre ni menu ⋮

Remplace (en partie) : 2026-12-04-type-sous-le-titre et 2026-11-27-menu-notification-serveur (pour le type « Avis »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « enlever le sous-titre et le menu de la notification
  avis ».
- **Ce qui est retenu** :
  - La page d'une invitation d'avis (`BookingReviewInvitation`, `MemberRatingInvitation`) sert `type_label: null`, donc
    plus de « Avis » sous le titre, et `menu: []`, donc plus de menu ⋮ ni de « Info ».
  - Le type le déclare dans `OfferNotificationFilter::types()` (`'page_label' => null`, `'page_menu' => false`).
    `NotificationFilters::typeLabel()` et le nouveau `hasPageMenu()` le lisent ; ces clés sont documentées dans le
    contrat `NotificationFilter`.
  - Les autres types gardent leur sous-titre et leur menu.
- **Motif** : la demande.
- **Portée** : web (`NotificationFilter`, `NotificationFilters`, `NotificationResource`, `OfferNotificationFilter`,
  `NotificationFiltersTest`). Rien dans l'app : elle n'affiche déjà ni sous-titre vide ni menu sans entrée.
- **Tranché par** : l'humain
