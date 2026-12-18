# `2026-12-17` — L'échéance d'une réservation : plus de rouge, une couleur selon sa proximité

- **Type** : décision
- **Question posée** : « arrivée dans x ... est-ce une bonne idée de mettre la pastille en rouge ? », réponse : non, le
  rouge dit « problème » ailleurs dans l'app (refus, annulation, suppression) ; puis « ok fais les couleurs proposées »
  (humain, chat du 2026-12-17).
- **Décision** : la pastille d'échéance d'une réservation acceptée (cartes du voyageur et de l'hôte, en-tête de sa page)
  n'est plus rouge :
  - « Arrivée dans 5 jours », « Visite dans 5 jours » : gris ;
  - « Arrivée demain », « Visite demain », « Arrivée aujourd'hui », « Visite aujourd'hui », « Départ aujourd'hui » :
    orange ;
  - « En cours » : vert.
- **Remplace** : le rouge (décisions 2026-12-02-reservations-echeance-pastille, 2026-12-10-compte-a-rebours et
  2026-12-12-pastille-echeance-hote-voyageur, pour la couleur).
- **Mécanisme** : `Booking::countdownTone()`, `BookingItem`, `OfferRequestItem`, `BookingSpaceMenu`.
- **Portée** : serveur seulement ; tests `BookingApiTest`, `BookingThreadTest`.
- **Tranché par** : humain.
