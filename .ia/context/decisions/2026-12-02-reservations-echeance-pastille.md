# `2026-12-02` — « Mes réservations » : l'échéance en pastille rouge

- **Type** : décision
- **Remplace en partie** : 2026-12-02-reservations-echeance-avis.md (l'échéance après les dates en gras)
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « mes réservations "dans x jours" n'est pas vraiment
  visible ».
- **Ce qui est retenu** : l'échéance d'une réservation acceptée (« Aujourd'hui », « Demain », « Dans 2 jours »,
  « En cours ») n'est plus collée aux dates : c'est une pastille rouge (teinte `danger`) en bas de la carte, essayée
  à la place du vert à la demande de l'humain (« essayer la couleur rouge ») ; comme « 3 demandes en attente » dans « Mes offres » (`ListItem::counter(..., tone, atBottom: true)` dans
  `BookingItem`).
- **Motif** : la demande.
- **Portée** : web (`BookingItem`, `BookingApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (signalement, puis la couleur rouge) ; la pastille en bas de carte : décidé seul.
