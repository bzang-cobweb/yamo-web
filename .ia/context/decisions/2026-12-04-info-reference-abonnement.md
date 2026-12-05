Remplacée en partie par : 2026-12-05-info-abonnement-sans-date-en-attente.md

# `2026-12-04` — « Info » d'une notification d'abonnement : « Valable jusqu'au », « Abonnement », « Référence »

- **Type** : décision
- **Complète** : 2026-12-04-info-texte-abonnement.md, 2026-12-04-info-lignes-message.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « info abonnement mettez une ligne pour la reférence ».
  Ensuite « mettre reférence après abonnement » (la référence dans le texte, sous la ligne « Abonnement »), aussitôt
  annulé (« annuler ») : la ligne à part est gardée ; puis « mettre dans cet ordre, une ligne valable jusqu'au, une
  ligne abonnement, une ligne reference » et « mettre les lignes avant le texte », puis « il manque la date d'expiration » et « remplace le label expire le par valable jusqu'au ».
- **Ce qui est retenu** : la page d'une notification d'abonnement sert des lignes (`info_lines`), affichées dans « Info »
  avant le texte (l'app les met désormais avant le texte, sous l'en-tête), dans cet ordre : « Valable jusqu'au » : la fin de la période obtenue pour un abonnement validé
  (« 4 mars 2027 »), la fin d'affichage actuelle de l'offre ou du partenaire en attente ou refusé (« 6 déc. 2026 ») ; « Abonnement — 3 mois · 13 500 FCFA », « Référence — STAY-… ». 
- **Motif** : la demande ; la référence à recopier en motif du paiement, à part du texte.
- **Portée** : web : `AddSubscriptionToNotificationThread`, traductions ; test `SubscriptionTest`. App :
  `NotificationDetailScreen` (les lignes avant le texte) ; test `NotificationDetailScreen.test`. Une app pas encore
  redéployée les montre après le texte.
- **Tranché par** : l'humain (demande dans le chat).
