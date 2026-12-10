# `2026-12-10` — L'échéance d'une réservation acceptée aussi en tête de sa page

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10, a retenu le point 5 des améliorations (compte à rebours) ;
  exécuté en mode nuit.
- **Décision** : une réservation acceptée, pas terminée, porte en tête de sa page (et de la page courte du calendrier),
  à côté du statut, la même pastille rouge que sur sa carte : « Dans 5 jours », « Demain », « Aujourd'hui », « En
  cours ». Le calcul vit sur le modèle (`Booking::countdown`), partagé par la carte et la page.
- **Motif** : savoir d'un coup d'œil quand on part, comme Airbnb.
- **Portée** : serveur seulement (`Booking::countdown`, `BookingItem`, `BookingSpaceMenu::tags`).
- **Tranché par** : l'humain (le point), session de nuit (la forme : la pastille existante).
