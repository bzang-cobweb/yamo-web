Remplacée par : 2026-12-04-encadre-ligne-compacte.md

# `2026-12-04` — L'encadré en tête d'une demande ou d'un abonnement, sur un fond

- **Type** : décision
- **Complète** : 2026-12-04-recapitulatif-centre-sans-bordure.md, 2026-12-04-encadre-abonnement.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « mettre un background sur l'encadré ».
- **Ce qui est retenu** : un encadré servi peut être `filled` : sur le fond des bulles de la conversation, sa marge
  intérieure gardée (sans bordure, elle n'était retirée en haut que faute de fond). Le récapitulatif d'une demande et
  l'encadré d'un abonnement sont servis centrés, sans bordure, sur ce fond.
- **Motif** : la demande.
- **Portée** : web : `BookingThreadDetailsService`, `AddSubscriptionToNotificationThread` ; tests `BookingThreadTest`,
  `SubscriptionTest`. App : `NotificationBox.filled`, `DetailBoxes` ; test `DetailBoxes.test`. Une app pas encore
  redéployée garde l'encadré sans fond.
- **Tranché par** : l'humain (demande dans le chat) ; le fond des bulles par Claude.
