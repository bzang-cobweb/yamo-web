Remplacée par : 2026-12-23-sans-delai-de-reponse.md
Remplacée en partie par : 2026-12-23-delai-de-reponse-fixe.md (le réglage)
# `2026-12-10` — Le délai de réponse de l'hôte

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10, a retenu le point 2 des améliorations (délai de réponse,
  comme Airbnb : « Répondez dans les 18 h », sans réponse la demande expire) ; exécuté en mode nuit.
- **Décision** :
  - Un réglage du back-office, « Délai de réponse à une réservation » (`settings.answer_hours`) : vide = 48 heures ;
    0 = pas de délai.
  - L'échéance est **fixée à l'envoi** (`bookings.answer_due_at` = envoi + délai) : changer le réglage ne vaut que pour
    les nouvelles réservations ; les réservations d'avant n'en ont pas et gardent la seule règle de la date.
  - Une réservation en attente expire au premier des deux : sa date passée (comme avant) ou son échéance de réponse
    atteinte. Message : « Cette réservation a expiré : l'hôte n'a pas répondu à temps. ». Elle passe dans « Annulées ».
  - Le temps qui reste se voit en orange : sur la carte de « Réservations reçues » (« Répondre sous 18 h »), en tête de
    la page (« Répondre sous 18 h » pour l'hôte, « Réponse attendue sous 18 h » pour le client). Au-delà de 48 h, en
    jours ; sous 1 h, « moins d'1 h ».
  - Un rappel à l'hôte (e-mail, SMS selon ses canaux, bouton « Répondre » vers la page) quand il reste 12 heures ou
    moins, une seule fois (`bookings.answer_reminded_at`), par `booking:remind-answer` chaque heure.
  - `booking:expire` passe de chaque nuit à chaque heure, pour enregistrer l'expiration à temps.
  - Les demandes de démonstration (envoyées à des dates passées) reçoivent une échéance à venir, échelonnée.
- **Motif** : qu'une demande ne reste pas des semaines sans réponse ; l'échéance fixée à l'envoi évite d'expirer
  d'un coup les réservations existantes et rend le délai prévisible pour les deux parties.
- **Portée** : migrations additives `2026_12_21_100000_add_answer_hours_to_settings` et
  `2026_12_21_100100_add_answer_deadline_to_bookings` ; `Booking` (`isExpired`, `scopeExpired`, `scopeAwaitingAnswer`,
  `answerTimeLeft`, `expiredMessageKey`), `BookingService::request` et `remindAnswer`, `BookingPolicy`,
  `OfferRequestItem`, `BookingSpaceMenu`, `RemindAnswersCommand`, `BookingAnswerReminder`, `SettingResource`,
  `routes/console.php`, `DemoSeeder`.
- **Corollaires** : le client n'est pas prévenu quand sa réservation expire faute de réponse (comme pour l'expiration
  par la date) — à trancher si on veut le prévenir.
- **Tranché par** : l'humain (le point), session de nuit (l'échéance fixée à l'envoi, 48 h par défaut, rappel à 12 h,
  pas d'alerte au client).
