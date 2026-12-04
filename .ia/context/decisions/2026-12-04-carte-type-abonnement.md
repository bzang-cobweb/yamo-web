# `2026-12-04` — Sur les cartes de notifications, le type seul : « Abonnement », « Demande de séjour », « Demande de visite »

- **Type** : décision
- **Remplace en partie** : 2026-12-04-notification-abonnement.md (le titre de la carte), 2026-11-22-notification-par-action.md
  et 2026-11-26-titres-type-de-demande.md (le titre de la carte d'une demande)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « du coup, vu que le statut est clair, mettre toujours dans
  les cards le type abonnement au lieu de refusé, validé, ... », puis « faire pareil pour les offres et mettre juste
  demande de visite ou demande de séjour ».
- **Ce qui est retenu** : la carte d'une notification d'abonnement (demande, validé, refusé, message) a pour titre
  « Abonnement » ; celle d'une demande, « Demande de séjour » ou « Demande de visite » (« Demande » sans type connu),
  quelle que soit l'étape. La pastille dit le statut ; les étapes restent dans le fil (« Abonnement validé · … »,
  « Demande de séjour acceptée »), et l'e-mail garde son sujet par étape. Une notification d'abonnement garde son étape
  dans ses données (`step`).
- **Motif** : la demande ; la pastille rend le statut redondant dans le titre.
- **Portée** : web : `SubscriptionNotification`, `SubscriptionMessageReceived`, `SubscriptionNotificationFilter::step()`,
  `BookingNotification::title()`, traductions (`notify.card_title`) ; tests `SubscriptionTest`, `BookingThreadTest`,
  `BookingNotificationsTest`. Les notifications déjà reçues gardent leur titre enregistré (mises à jour en base locale).
  Rien dans l'app.
- **Tranché par** : l'humain.
