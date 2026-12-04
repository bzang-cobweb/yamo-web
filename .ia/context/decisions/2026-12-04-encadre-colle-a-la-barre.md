Remplacée par : 2026-12-04-encadre-note-centree.md

Remplacée en partie par : 2026-12-04-encadre-ligne-compacte.md (le style ; collé, d'un bord à l'autre, reste)

# `2026-12-04` — L'encadré en tête d'une demande ou d'un abonnement, collé à la barre du haut, d'un bord à l'autre de l'écran

- **Type** : décision
- **Complète** : 2026-12-04-encadre-sur-fond.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « l'encadré doit être collé à la barre du haut, sans radius
  sur les bords et la largeur doit être adapté au contenu », puis, aussitôt : « remettre les radius et laisser juste un
  petit espace avec la barre du haut », puis « l'encadré occupe toute la largeur de la fenêtre » et, précisé, « toute la largeur de la fenêtre » ; ses coins, arrondis ou droits : « Coins droits » ; enfin « enlever l'espace entre l'encadré et la barre du
  haut ».
- **Ce qui est retenu** : un encadré servi peut être `attached` : d'un bord à l'autre de l'écran, par-dessus les marges
  de la page, coins droits (un bandeau sous la barre du haut), son contenu centré ; premier
  encadré du haut (sans statut servi au-dessus), aucun espace entre lui et la barre du haut. Le
  récapitulatif d'une demande et l'encadré d'un abonnement sont servis ainsi (centrés, sans bordure, sur un fond).
- **Motif** : la demande.
- **Portée** : web : `BookingThreadDetailsService`, `AddSubscriptionToNotificationThread` ; tests `BookingThreadTest`,
  `SubscriptionTest`. App : `NotificationBox.attached`, `DetailBoxes`, `NotificationDetailScreen` ; test
  `DetailBoxes.test`. Une app pas encore redéployée garde l'encadré plus bas, sur toute la largeur.
- **Tranché par** : l'humain (demande dans le chat).
