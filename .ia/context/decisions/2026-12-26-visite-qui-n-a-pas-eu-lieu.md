# `2026-12-26` — Dire aussi qu'une visite n'a pas eu lieu

- **Type** : décision
- **Demande de l'humain** : « faire le point 3 » (chat du 2026-12-26), le point étant : « Une visite où personne n'est venu ».
- **Ce qui est retenu** : la même déclaration, la même contestation et la même décision de l'équipe que pour un séjour
  (2026-12-25-sejour-qui-n-a-pas-eu-lieu).
- **Décidé seul** :
  - du jour de la visite à deux jours après, même « Terminée » : une visite l'est dès le lendemain, un seul jour serait trop court ;
  - le client lit « Je n'ai pas pu visiter » ; les textes ne parlent ni de nuits ni d'avis ;
  - rétablie : acceptée le jour même, terminée ensuite ; elle n'occupe rien, donc personne n'est refusé et rien ne l'empêche ;
  - dans « Mesures », les visites comptent avec les séjours, sans chiffre à part.
- **Motif** : l'équipe ne voyait pas les membres qui manquent souvent leurs visites.
- **Portée** : toutes les annonces qui se visitent (location, meublé, colocation, vente) ; web seulement. Une phrase de plus dans les
  conditions d'utilisation, à relire par le juriste.
- **Corollaires** : « Terminée » s'annule dans ce seul cas (`BookingService::markCancelled`). Les textes d'une visite sont dans
  `no_visit`, seulement ceux qui diffèrent de `no_stay` (`Booking::noStayKey`).
