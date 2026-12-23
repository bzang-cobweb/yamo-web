Remplacée par : 2026-12-23-sans-delai-de-reponse.md
Remplace (en partie) : 2026-12-10-delai-de-reponse.md, 2026-12-10-periode-aujourd-hui.md

# `2026-12-11` — « Répondre sous … » à la place de « En attente » ; le lien sans filtre de statut

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-11 : « répondre sous x remplace le tag en attente dans la
  page, enlever le filtre statut par défaut depuis reservations recues ».
- **Décision** :
  - En tête de la page d'une réservation en attente avec une échéance de réponse, une seule pastille orange : « Répondre
    sous 18 h » (l'hôte), « Réponse attendue sous 18 h » (le client), à la place de « En attente ». Sans échéance (les
    réservations d'avant), « En attente » reste.
  - Le lien « Réservations reçues » de « Mon espace » ouvre la liste sans filtre de statut (`offer` vide seulement), sur
    sa période par défaut.
- **Motif** : la demande ; une pastille qui dit à la fois le statut et le temps qui reste.
- **Portée** : serveur seulement (`BookingSpaceMenu::tags`, `OfferServiceProvider`).
- **Tranché par** : l'humain.
