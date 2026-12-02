# `2026-12-02` — Démo : un séjour terminé d'Awa Ngono, à noter

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « ajouter un exemple de réservation terminée que awa ngono
  peut donner un avis dans la base locale ».
- **Ce qui est retenu** : `DemoSeeder::completedForReview` : un séjour du membre de démo à la « Maison meublée à
  Bastos » (offre d'un visiteur, qu'elle n'a pas notée), du jour -8 au jour -5, 2 voyageurs, demandé et accepté il y a
  dix jours, notifié comme les autres demandes. Rejouable (rien s'il existe déjà), relancé par `booking:reset`. Créé
  dans la base locale par `db:seed --class=DemoSeeder`. Sa carte de « Mes réservations » porte « Laisser un avis ».
- **Motif** : la demande ; voir le bouton « Laisser un avis » (décision 2026-12-02-reservations-echeance-avis).
- **Portée** : web (`database/seeders/DemoSeeder.php`, base locale).
- **Tranché par** : l'humain (demande dans le chat) ; l'offre et les dates : décidé seul (le studio de Bonanjo avait
  déjà son avis).
