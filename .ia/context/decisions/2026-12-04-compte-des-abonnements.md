Remplacée en partie par : 2026-12-23-comptes-prevenus-par-pays.md
# `2026-12-04` — Un compte du back-office pour les abonnements

- **Type** : décision
- **Complète** : 2026-12-04-messages-abonnement.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « ajoute donc un utilisateur backoffice pour les
  abonnements ».
- **Ce qui est retenu** : un réglage de la page Application, onglet « Abonnements » : « Compte prévenu des abonnements »
  (`settings.subscription_notify_user_id`, un compte du back-office). Il reçoit les messages des propriétaires au sujet de
  leurs abonnements, à la place du compte prévenu des demandes de partenaire ; vide : le premier super administrateur.
- **Motif** : la demande ; séparer les abonnements des demandes de partenaire.
- **Portée** : web : migration additive, `Setting::subscriptionNotifyUser()`, `SettingResource`, `SubscriptionService`,
  traductions ; tests `ApplicationTest`, `SubscriptionTest`, `UserSubscriptionResourceTest`. Rien dans l'app.
- **Tranché par** : l'humain.
