# `2026-12-04` — L'encadré en tête d'une demande ou d'un abonnement : le statut seul, collé à la barre

- **Type** : décision
- **Complète** : 2026-12-04-encadre-note-centree.md ; remplace en partie 2026-12-02-recapitulatif-demande.md et
  2026-12-04-encadre-abonnement.md (leur contenu)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « laisser uniquement le statut dans l'encadré », puis
  « mettre le background », « coller l'encadré à la barre du haut », « enlever le background », « encadré adapté au contenu sans padding » et « mettre le background sur l'encadré ».
- **Ce qui est retenu** : l'encadré en tête d'une demande et d'un abonnement ne porte plus que la pastille de son statut
  réel, centrée, sans cadre, collé à la barre du haut (`attached`), à la taille de la pastille (`fit`), sur le fond des bulles
  (`filled`) avec juste une petite marge en haut et en bas, aucune sur les côtés (« il reste des espaces à gauche et
  droite de l'encadré »), coins arrondis ; ni titre (vide) ni texte. Les dates, les voyageurs et
  le prix d'une demande sont dans « Info » ; la durée, le prix et la référence d'un abonnement dans le fil et « Info ».
  L'app n'affiche plus de ligne vide pour un encadré sans titre, et un encadré collé a une petite marge égale
  au-dessus et au-dessous (8 points), pour que la pastille ne touche pas la barre.
- **Motif** : la demande.
- **Portée** : web : `BookingThreadDetailsService`, `AddSubscriptionToNotificationThread`, traductions (`detail_reference`
  retirée) ; tests `BookingThreadTest`, `SubscriptionTest`. App : `DetailBoxes` ; test `DetailBoxes.test`. Une app pas
  encore redéployée affiche une ligne vide sous la pastille.
- **Tranché par** : l'humain.
