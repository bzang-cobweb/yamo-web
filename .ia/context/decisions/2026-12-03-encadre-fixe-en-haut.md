# `2026-12-03` — Page d'une notification : les encadrés du haut fixés au-dessus des messages

- **Type** : décision
- **Complète** : 2026-11-27-detail-sans-zone-fixe.md (une zone fixe revient, pour les seuls encadrés servis en tête)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « l'encadré n'est pas visible si plusieurs messages » ;
  constat : la page s'ouvre sur le dernier message, l'encadré en tête du défilement sort de l'écran (même défaut pour le
  récapitulatif d'une demande) ; options : le fixer en haut (app), le mettre sous les messages (serveur), le mettre dans
  « Info » ; réponse : « ok mettre l'encadré en fixe en haut avant les messages ».
- **Ce qui est retenu** : `NotificationDetailScreen` montre les encadrés `position: top` dans une zone fixe sous la barre
  du haut, à la largeur du fil ; seuls les messages défilent dessous. Sans encadré du haut, pas de zone. Les encadrés du
  bas restent sous la conversation.
- **Motif** : le statut d'un partenaire, le récapitulatif d'une demande doivent se voir à l'ouverture.
- **Portée** : app (`NotificationDetailScreen`, `DetailBoxes` sans marge sous les encadrés du haut,
  `NotificationDetailScreen.test.tsx`). Placement fixé côté app, avec l'accord de l'humain ; redéploiement nécessaire.
- **Tranché par** : l'humain (choix dans le chat).
