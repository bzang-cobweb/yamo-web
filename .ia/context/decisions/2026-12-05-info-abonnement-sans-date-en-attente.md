Remplace en partie : 2026-12-04-info-reference-abonnement.md (la fin d'affichage actuelle en attente ou refusé)

# `2026-12-05` — « Info » d'un abonnement : pas de date tant qu'il n'est pas validé

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « la date valable jusqu'au prête confusion si statut en
  attente de paiement » ; deux choix proposés (« Affiché jusqu'au » ou enlever la ligne) ; réponse : « Enlever la
  ligne ».
- **Ce qui est retenu** : dans « Info » d'une notification d'abonnement, « Valable jusqu'au » n'apparaît que pour un
  abonnement validé, avec sa propre fin ; en attente de paiement ou refusé, pas de ligne de date (avant : la fin
  d'affichage actuelle sous le même libellé). « Abonnement » (durée, prix) et « Référence » ne changent pas.
- **Portée** : `AddSubscriptionToNotificationThread`, tests ; aucun changement de l'app.
- **Tranché par** : humain
