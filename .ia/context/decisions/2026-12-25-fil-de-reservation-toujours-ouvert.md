Remplace : 2026-12-08-notification-terminee-sans-ecrire.md
Remplace (en partie) : 2026-12-08-contrat-conversations.md (question 1)

# `2026-12-25` — Le fil d'une réservation reste ouvert, quel que soit son statut

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-25 : « mais pourquoi le fil se ferme ? », puis « pourquoi ne pas laisser ouvert
  tout le temps ? ».
- **Décision** : on écrit dans le fil d'une réservation même refusée, annulée, expirée ou terminée. Une réservation qui n'est plus en cours
  a un fil fermé si Stay l'a annulée, si l'un des deux a bloqué l'autre, ou si l'un des deux est suspendu ou supprimé.
- **Tranché par** : humain, 2026-12-25 (« Laisser ouvert »), sur la recommandation de la session, exceptions comprises.
- **Motif** : depuis que l'annonceur annule jusqu'à la veille, le client ne pouvait rien répondre ; après un séjour, il reste souvent à se
  parler (objet oublié, caution). Bloquer et signaler suffisent contre les abus.
- **Portée** : `Booking::acceptsMessages()`, serveur seulement ; toutes les réservations, anciennes comprises.
- **Corollaires** :
  - le téléphone garde sa règle : seulement une réservation acceptée ;
  - en cours, le fil reste ouvert même entre deux membres en blocage, comme avant ;
  - le panneau d'un membre bloqué suit `Booking::isOngoing()`, et non plus l'ouverture du fil.
