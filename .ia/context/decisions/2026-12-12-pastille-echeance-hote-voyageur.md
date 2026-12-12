# `2026-12-12` — L'échéance d'une réservation acceptée, en pastille, pour l'hôte comme pour le voyageur

Remplace (en partie) : 2026-12-02-reservations-echeance-avis.md — les libellés de l'échéance.

- **Type** : décision
- **Question posée** : « appliquer les recommandations sur ce qui manque par rapport au voyageur et au hôte, le tout
  sous forme de pastille » (humain, chat du 2026-12-12).
- **Décision** : une réservation acceptée, pas terminée, a une pastille rouge en bas de sa carte, la même pour le
  voyageur (« Mes réservations ») et l'hôte (« Réservations reçues », listes de la page d'une offre, calendrier), et en
  tête de sa page :
  - séjour : « Arrivée dans 5 jours », « Arrivée demain », « Arrivée aujourd'hui », « En cours », « Départ aujourd'hui » ;
  - visite : « Visite dans 3 jours », « Visite demain », « Visite aujourd'hui ».
  Avant : « Dans 5 jours », « Demain », « Aujourd'hui », « En cours », côté voyageur seulement.
- **Motif** : la demande ; l'hôte n'avait rien sur ses cartes, et « Aujourd'hui » ne disait pas arrivée ou départ.
- **Portée** : `Booking::countdown` (un seul domicile), `OfferRequestItem`, lang `booking.list.when.*` (fr, en, de ;
  anciennes clés `when_*` retirées) ; serveur seulement.
- **Tranché par** : humain.
