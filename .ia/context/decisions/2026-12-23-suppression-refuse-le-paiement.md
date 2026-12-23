# `2026-12-23` — Supprimer une annonce ou un partenaire refuse son paiement en attente

- **Type** : décision
- **Demande de l'humain** : « si une annonce ou un partenaire est supprimé, le paiement en attente doit être annuler/refuser au même
  moment » (chat du 2026-12-23).
- **Ce qui est retenu** : à la suppression, d'où qu'elle vienne, les demandes en attente des mises en avant (annonce, partenaire) et de
  l'abonnement d'un partenaire passent à « Refusé », sans auteur, avec un motif qui invite à contacter l'équipe si c'était déjà payé.
- **Corollaires** : les lecteurs du fil sont prévenus, pas l'équipe. Un pack d'annonces, partagé, garde sa demande. Une restauration ne
  remet pas la demande. « Refusé » plutôt qu'« Annulé », comme pour un compte vidé.
- **Portée** : `HasSubscriptions` (`deleting`), `SubscriptionService::refuseForDeleted`, `SubscriptionNotification` (`$deleted`).
- **Tranché par** : l'humain.
