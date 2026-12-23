# `2026-12-23` — Un rappel à l'annonceur, 72 heures après une demande sans réponse

- **Type** : décision
- **Remplace** : `2026-12-23-sans-delai-de-reponse.md`, pour le rappel seulement ; le temps restant reste supprimé.
- **Demande de l'humain** : « remettre le rappel, juste le rappel 72 jours après la demande. le rappel n'est pas envoyé si la
  réservation est passée » (chat du 2026-12-23). « 72 jours » est lu comme 72 heures.
- **Ce qui est retenu** : une fois par réservation, par e-mail et SMS selon ses canaux, à l'annonceur seul, 72 heures après l'envoi
  si elle attend encore et que sa date n'est pas passée. Aucun délai ni expiration n'y est annoncé.
- **Corollaires** : une demande dont la date passe avant 72 heures n'est pas rappelée. Rien n'est écrit dans le fil, comme avant.
- **Réglable** : `settings.answer_reminder_hours`, onglet « Réservations » d'« Application » ; de 1 à 720 heures, vide : 72 (« je ne
  trouve pas le champ des 72h », chat du 2026-12-23).
- **Portée** : `RemindAnswersCommand`, `Setting::answerReminderHours()`, `BookingAnswerReminder`, `routes/console.php`.
- **Tranché par** : l'humain.
