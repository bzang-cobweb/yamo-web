# `2026-12-02` — Le rappel de la veille d'un séjour ou d'une visite accepté

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « 1,2,3,4 et 5 » parmi les pistes proposées (celle-ci : la 2).
- **Ce qui est retenu** :
  - Commande `booking:remind`, chaque jour à 10:00 (`routes/console.php`) : pour chaque demande acceptée qui commence
    le lendemain, une notification `BookingReminder` au membre (« Votre séjour à « … » commence demain (…). », vers
    « Mes réservations ») et à l'hôte (« … arrive demain à « … » (…). », vers le calendrier de l'offre sur ce jour) ;
    textes de visite à part ; dans l'onglet, par e-mail et SMS selon les canaux. Une seule fois : colonne
    `bookings.reminded_at` (migration `2026_12_02_220000`).
  - Textes `offer::booking.notify.reminder.*` (fr/en/de).
- **Motif** : ne pas oublier une arrivée.
- **Portée** : web (commande, notification, migration, `Booking`, `OfferServiceProvider`, `routes/console.php`, textes,
  `RemindBookingsCommandTest`). Rien dans l'app.
- **Tranché par** : l'humain (choix dans le chat) ; l'heure (10:00), les liens et les textes : décidé seul.
