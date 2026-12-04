# `2026-12-04` — Les notifications d'abonnement d'une offre dans l'onglet Notifications de « Mes offres »

- **Type** : décision
- **Complète** : 2026-12-02-notifications-espace-proprietaire.md, 2026-12-04-fil-des-abonnements.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « je ne vois aucune notifications de type subscription dans
  les notifications dans mes offres ».
- **Constat** : l'onglet garde les notifications dont `data.offer_id` est une offre du propriétaire ; celles d'abonnement
  n'en portaient pas.
- **Ce qui est retenu** : une notification d'abonnement porte ce que donne sa cible
  (`Subscribable::subscriptionNotificationData()`) : `offer_id` pour une offre, `partner_id` pour un partenaire. Elle
  apparaît donc dans l'onglet Notifications de « Mes offres », passe le filtre « Logement » et la recherche par titre,
  et allume le point de la cloche tant qu'elle n'est pas lue. Pas de type « Abonnement » dans le filtre « Type » pour
  l'instant.
- **Motif** : toute la vie d'une offre au même endroit.
- **Portée** : web : `Subscribable`, `Offer`, `Partner`, `SubscriptionNotification` ; test `SubscriptionTest`. Les
  notifications déjà envoyées n'ont pas `offer_id` (complétées en base locale seulement). Rien dans l'app.
- **Tranché par** : l'humain (constat) ; la forme par Claude.
