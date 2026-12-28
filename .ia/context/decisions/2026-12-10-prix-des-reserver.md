Remplacée par : 2026-12-28-total-avant-envoi.md

# `2026-12-10` — « Réserver » : le prix détaillé avant l'envoi

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10, a retenu le point 9 des améliorations (le prix détaillé
  dès « Réserver », comme Airbnb et Booking) ; exécuté en mode nuit.
- **Décision** :
  - Un séjour : sous le départ, le prix à l'unité, la caution s'il y en a une et la règle du total — « 25 000 FCFA /
    jour · Caution : 100 000 FCFA. Total : prix × durée + caution, dans le détail une fois envoyée. » ; sans caution,
    le texte d'avant.
  - La visite d'une location au mois avec caution ou avance : sous la date de visite, ce qu'il faudra payer à
    l'entrée — « Loyer : 180 000 FCFA / mois · à l'entrée : 2 mois de caution et 6 mois d'avance, soit 1 440 000 FCFA. »
    (« (sans charges) » avec des charges, comme sur la page).
  - Pas de total calculé en direct selon les dates : l'app ne sait pas recalculer un texte servi pendant la saisie ;
    l'ajouter changerait l'app (règle serveur-d'abord) : laissé à l'humain.
- **Motif** : rassurer avant d'envoyer, sans changer l'app.
- **Portée** : serveur seulement (`OfferBookingForm::stayPriceHelp` et `moveInHelp` ; textes
  `booking.form.price_help_deposit`, `move_in_help`, `and`, `without_charges`).
- **Tranché par** : l'humain (le point), session de nuit (la forme : en aide sous le champ, sans calcul en direct).
