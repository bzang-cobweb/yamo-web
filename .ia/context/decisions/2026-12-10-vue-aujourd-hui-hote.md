Remplacée (en partie) par : 2026-12-10-periode-aujourd-hui.md

# `2026-12-10` — « Réservations reçues » : « À répondre » d'abord et le résumé du jour

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10, a retenu le point 1 des améliorations (une vue
  « Aujourd'hui » de l'hôte, comme Airbnb : à répondre, arrivées, en cours, départs) ; exécuté en mode nuit.
- **Décision** :
  - « Réservations reçues » a une quatrième période, en premier : « À répondre » (les réservations qui attendent sa
    réponse, avant leur date et leur échéance). La liste s'ouvre dessus s'il y en a, sinon sur « À venir ». Pas de filtre
    de statut sous « À répondre ».
  - Sous le titre de la liste (sans offre choisie), le résumé du jour sur ses réservations acceptées : « Aujourd'hui :
    1 arrivée · 1 départ · 2 en cours » ; rien s'il n'y a rien.
  - « Avis à donner » reste dans « Avis » (déjà servi) ; « Mes réservations » (le client) ne change pas.
- **Motif** : ouvrir l'espace de l'hôte sur ce qui demande une action, sans écran nouveau ni changement de l'app : une
  période de plus et un sous-titre, déjà servis.
- **Portée** : serveur seulement (`Booking::TO_ANSWER`, `scopeInPeriod`, `BookingFilters::period` et `PERIOD_STATUSES`,
  `ReceivedBookingListing::filters`, `headingFor` ; textes `booking.profile.period_answer` et `booking.profile.today.*`).
- **Tranché par** : l'humain (le point), session de nuit (la forme : une période « À répondre » et un résumé, plutôt
  qu'un tableau de bord à part).
