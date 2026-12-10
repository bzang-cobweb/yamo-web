# `2026-12-11` — Le résumé du jour compte les visites à part

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-11 : « ces informations sont pour les séjours, du coup est-ce
  qu'il faut une entrée séjour et visite au lieu de tout mélanger dans réservations ? » ; recommandation acceptée :
  « oui fais le résumé avec les visites ».
- **Décision** :
  - Une seule entrée « Réservations » (et « Réservations reçues ») pour les séjours et les visites : la journée de l'hôte
    mélange les deux ; le filtre « Séjour / Visite » et la ligne de chaque carte les distinguent déjà.
  - Le résumé du jour, sous « Aujourd'hui » : arrivées, départs et séjours en cours ne comptent que des séjours ; les
    visites du jour ont leur compte — « 1 arrivée · 1 départ · 1 en cours · 2 visites ». Une visite n'est plus comptée
    comme une arrivée.
- **Motif** : un résumé juste, sans dédoubler les listes.
- **Portée** : serveur seulement (`ReceivedBookingListing::today` ; texte `booking.profile.today.visits`).
- **Tranché par** : l'humain.
