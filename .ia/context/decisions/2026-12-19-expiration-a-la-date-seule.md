# `2026-12-19` — Une réservation en attente n'expire qu'à sa date

- **Type** : décision
- **Question posée** : « pourquoi une réservation du 22 décembre est marquée comme expirée ? », « l'hôte a encore le temps
  de répondre non ? » — cause : le délai de réponse (décision 2026-12-10-delai-de-reponse) la faisait expirer 48 h après
  l'envoi, quelle que soit sa date. Options : garder le délai, ou expirer à la date seule.
- **Réponse de l'humain** : « Expirer à la date seule ».
- **Ce qui est retenu** :
  - Une réservation en attente expire seulement quand sa date est passée (l'arrivée d'un séjour, la dernière date
    proposée d'une visite) ; son échéance de réponse ne la fait plus expirer (`Booking::isExpired`, `scopeExpired`,
    `scopeAwaitingAnswer`). L'hôte peut répondre jusqu'à la date.
  - L'échéance (`answer_due_at`, réglage « Délai de réponse ») reste : « Réponse attendue sous … » et le rappel à
    l'hôte 12 h avant ; une fois passée, plus de temps restant affiché, la pastille redevient « En attente ».
  - Le message « l'hôte n'a pas répondu à temps » (`booking.expired_unanswered`) disparaît.
- **Portée** : web (`Booking`, traductions). Remplace la partie « expire à son échéance » de 2026-12-10-delai-de-reponse.
- **Corollaires** : les réservations déjà enregistrées « Expirée » faute de réponse le restent (en local, 12 demandes
  de démonstration à venir).
- **Tranché par** : humain
