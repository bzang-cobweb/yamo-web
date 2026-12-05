# `2026-12-05` — Page d'une notification d'abonnement : « Prolonger » dans le menu ⋮

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « dans la page de détail notification abonnement,
  ajouter un lien prolonger ».
- **Ce qui est retenu** : le menu ⋮ de la page d'une notification d'abonnement (d'une offre ou d'un partenaire) gagne
  « Prolonger », après « Info », quand il est proposé au lecteur, dans les mêmes conditions que partout
  (`ExtendAction::record` : il gère l'abonnement, l'offre ou le partenaire est publié, dans ses derniers jours, fini ou
  sans dates, aucun abonnement en attente, une formule proposée) ; il ouvre l'écran des formules
  (`/profile/subscription.extend?record=…`) dans un panneau. « Écrire » reste le bouton du bas.
- **Portée** : `AddSubscriptionToNotificationThread`, tests ; aucun changement de l'app.
- **Tranché par** : humain
