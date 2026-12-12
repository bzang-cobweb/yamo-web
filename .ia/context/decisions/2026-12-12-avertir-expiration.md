# `2026-12-12` — Une demande qui expire : le client et l'annonceur sont prévenus

Remplace (en partie) : 2026-11-22-statut-expire-enregistre.md — « Personne n'est prévenu ».

- **Type** : décision
- **Question posée** : « faire les avertissements quand une demande expire aux 2 » (humain, chat du 2026-12-12).
- **Décision** : la tâche horaire qui passe en « Expirée » les demandes sans réponse (délai de réponse passé, ou date
  arrivée) prévient, une fois :
  - le client : « L'hôte n'a pas répondu à temps à votre réservation … : elle a expiré. Vous pouvez en faire une autre. » ;
  - l'annonceur : « Vous n'avez pas répondu à temps à la réservation de … : elle a expiré. »
  Par e-mail et SMS selon les canaux de chacun ; le bouton ouvre la page de la réservation. Rien n'est écrit dans la
  discussion.
- **Motif** : la demande ; le client n'apprenait l'expiration qu'en ouvrant l'app.
- **Portée** : `ExpireBookingsCommand` (une par une, plus en masse), notification `BookingExpired`, textes
  `booking.notify.expired.*` (fr, en, de).
- **Corollaires** : au déploiement, les demandes déjà en attente et passées seront prévenues à la première exécution.
- **Tranché par** : humain.
