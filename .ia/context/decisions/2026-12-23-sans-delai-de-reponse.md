Remplacée en partie (le rappel) par : 2026-12-23-rappel-sans-reponse-72-heures.md
# `2026-12-23` — Plus de délai de réponse à une réservation

- **Type** : décision
- **Remplace** : `2026-12-23-delai-de-reponse-fixe.md`, `2026-12-10-delai-de-reponse.md`, `2026-12-11-repondre-sous-a-la-place.md`.
- **Demande de l'humain** : « supprimer les endroits ou Délai de réponse à une réservation servait encore » (chat du 2026-12-23).
- **Ce qui est retenu** : une demande est « En attente » des deux côtés jusqu'à sa date, puis « Expirée ». Plus de « Réponse attendue
  sous … », plus de rappel à l'annonceur (e-mail, SMS), plus de tâche `booking:remind-answer`.
- **Corollaires** : l'annonceur est averti à l'envoi et à l'expiration, sans relance entre les deux. Les colonnes
  `bookings.answer_due_at`, `bookings.answer_reminded_at` et `settings.answer_hours` restent en base, plus lues.
- **Portée** : `Booking`, `BookingService`, `OfferRequestItem`, `BookingSpaceMenu`, `routes/console.php`, `DemoSeeder`. Rien dans l'app.
- **Tranché par** : l'humain.
