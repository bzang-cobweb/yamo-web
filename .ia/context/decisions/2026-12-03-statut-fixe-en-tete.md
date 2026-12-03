Remplace : 2026-12-03-statut-sous-le-titre.md

# `2026-12-03` — Page des messages d'un partenaire : le statut fixé en tête du contenu

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « sortir le statut du tag de l'entête et en faire un
  sticky dans le contenu ».
- **Ce qui est retenu** : le serveur sert toujours le statut dans l'en-tête de la page (`heading.tag`, pour les comptes du
  partenaire) ; l'app ne le met plus dans la barre du haut mais en tête du contenu, dans la zone fixe au-dessus des
  messages (celle des encadrés du haut), centré, sans encadré ; seuls les messages défilent dessous. `BackHeader`
  revient à son état d'avant (pas d'élément sous le titre).
- **Motif** : la demande.
- **Portée** : app (`NotificationDetailScreen`, `NotificationDetailScreen.test.tsx`). Redéploiement de l'app.
- **Tranché par** : l'humain (demande dans le chat).
