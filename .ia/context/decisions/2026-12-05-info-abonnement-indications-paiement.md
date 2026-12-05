# `2026-12-05` — Fil d'abonnement : « Info » montre toujours les indications de paiement

Remplace : 2026-12-04-info-texte-abonnement.md (en partie : le texte de « Info »)

- **Type** : décision
- **Question posée** : « abonnement -> info lien -> toujours mettre les indications de paiement à la place du message ».
- **Ce qui est retenu** : sur la page d'une notification du fil d'un abonnement (offre ou partenaire), le texte de « Info », sous les lignes « Abonnement » et « Référence », est **toujours** les indications de paiement du pays de l'offre ou du partenaire (`Setting::paymentInstructions`), à la place du message de la notification, quel que soit son statut (en attente, validé, refusé) et pour les messages du fil aussi. Sans indications réglées pour ce pays ni par défaut, le message reste.
- **Mécanique** : `AddSubscriptionToNotificationThread` remplace `summary` (et vide `text_links`) sur la page seulement ; les cartes de la liste ne changent pas.
- **Motif** : demande de l'humain ; servi, aucune version de l'app.
- **Corollaires** : `SubscriptionTest` (refusé : sans indications, le message ; avec, les indications).
- **Tranché par** : humain, 2026-12-05
