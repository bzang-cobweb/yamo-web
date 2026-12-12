# `2026-12-11` — « Réservations » d'une offre : la même présentation que la liste

- **Type** : décision
- **Question posée** : « page détail offre messages et réservations doivent reprendre les mêmes affichages » (humain,
  chat du 2026-12-11).
- **Décision** : la liste ouverte par « Réservations » de la page d'une offre se présente comme « Réservations » du
  profil : le titre par période (« 3 réservations aujourd'hui », « 1 réservation à venir ») et, sous « Aujourd'hui », le
  résumé du jour. La période d'ouverture et le résumé se calculent sur **cette offre seule** : une offre sans rien
  aujourd'hui s'ouvre sur « À venir ».
- **Motif** : la demande ; avant, « 3 réservations » sans période ni résumé, et une ouverture sur « Aujourd'hui » vide
  quand d'autres offres avaient du monde.
- **Portée** : `ReceivedBookingListing` (`headingFor`, `filters`, `defaultPeriod`, `today`, `owned`). « Messages » de
  la page d'une offre avait déjà la présentation de la liste : inchangé.
- **Corollaires** : le défaut de la période, lu par `validFilters` avant les filtres, prend l'offre dans la requête
  (`filter[offer]`).
- **Tranché par** : humain.
