Remplace en partie : 2026-12-05-fil-partenaire-statut-validation.md (la place du statut), 2026-12-03-statut-sous-le-titre.md

# `2026-12-05` — Le statut d'une notification, partout comme celui d'un abonnement

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « le style et l'affichage du statut d'une notification
  abonnement doit être repris par toutes les autres notification qui affiche le statut ».
- **Ce qui est retenu** : le statut en tête de la page d'une notification est le même encadré partout
  (`Modules\Notification\Support\StatusBox`) : la pastille seule, centrée, sans cadre, collée à la barre du haut d'un bord
  à l'autre, sur le fond des bulles (décisions 2026-12-04-encadre-statut-seul et 2026-12-04-encadre-note-centree). Une
  demande et un abonnement l'avaient déjà, maintenant par cet encadré partagé ; un partenaire le prend pour le statut de
  sa validation, pour ses comptes, au lieu de la pastille sous le titre (`heading.tag`, plus servie).
- **Portée** : `StatusBox`, `BookingThreadDetailsService`, `AddSubscriptionToNotificationThread`,
  `AddPartnerToNotificationThread`, tests ; aucun changement de l'app.
- **Tranché par** : humain
