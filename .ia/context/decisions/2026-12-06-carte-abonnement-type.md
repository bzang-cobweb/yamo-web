# `2026-12-06` — Carte d'abonnement : « Abonnement · Offre », « Abonnement · Partenaire »

Remplace (en partie) : 2026-12-04-carte-type-abonnement.md (la carte ne disait que « Abonnement »)

- **Type** : décision
- **Question posée** : « on ne voit pas la différence au niveau des cards entre type d'abonnement ».
- **Ce qui est retenu** : le titre d'une notification d'abonnement (étapes et messages), sur sa carte et sa page, dit ce que l'abonnement fait afficher, d'après son fil : « Abonnement · Offre », « Abonnement · Partenaire » (en, de : traduits) ; la pastille dit toujours le statut. Les titres déjà enregistrés sont réécrits dans la langue du destinataire (migration réversible).
- **Mécanique** : `SubscriptionNotification::cardTitle()`, à l'envoi (`toArray` des deux notifications) et à l'affichage pour qui ne l'a pas reçue (`SubscriptionNotificationFilter::title`).
- **Portée** : servi ; migration `Modules/Subscription/database/migrations/2026_12_15_130000_retitle_subscription_notifications.php` à passer en production.
- **Corollaires** : `SubscriptionTest`.
- **Tranché par** : session (réponse à la remarque de l'humain), 2026-12-06 ; complété par 2026-12-06-filtre-offre-ou-partenaire.
