# `2026-12-04` — Écrire dans le fil d'une demande ; « Écrire » en bas une fois la demande répondue

- **Type** : décision
- **Complète** : 2026-12-02-repondre-sur-la-demande.md, 2026-12-01-detail-demande-sans-mes-reservations.md ; remplace
  en partie 2026-11-22-avis-apres-demande-terminee.md et 2026-11-22-inviter-avis-depuis-la-demande.md (la place de leur
  bouton)
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « pour une notification d'une offre, est-ce une bonne idée
  de déplacer les boutons refuser, accepter dans le menu et garder toujours que le bouton écrire ? » ; recommandé :
  garder la décision en bas tant que la demande attend, « Écrire » ensuite ; réponse : « le fil réservation d'une offre,
  ok fais le mais ne pas mettre écrire dans le menu pour le moment ».
- **Ce qui est retenu** :
  - le membre et l'auteur de l'offre s'écrivent dans le fil de la demande (`booking:12`) : formulaire
    `offer.booking.message` (titré du prénom du destinataire), `POST /api/v1/bookings/{id}/messages`, une seule
    notification (`BookingMessageReceived`) à l'autre partie, son auteur en `user_id` ; un autre compte : 404 ;
  - la carte d'un message dit la demande (« Demande de séjour ») et son statut réel ; le type « Réservation » du filtre
    comprend ces messages ;
  - les boutons : tant que la demande attend une réponse, la décision en bas (« Accepter » et « Refuser » pour le
    propriétaire ; « Modifier » et « Annuler » pour le membre), pas d'« Écrire » ; ensuite, « Écrire » en bas pour les
    deux, et dans le menu ⋮ « Annuler » (le membre, tant qu'elle est annulable), « Laisser un avis » ou « Modifier mon
    avis » (le membre, terminée), « Inviter à donner un avis » (le propriétaire, terminée sans avis).
- **Motif** : la décision reste au premier plan quand elle est attendue ; ensuite, la conversation.
- **Portée** : web : `BookingMessageReceived`, `BookingMessageForm`, `BookingController::message()`, route,
  `BookingPolicy::message()`, `OfferNotificationFilter`, `BookingThreadDetailsService`, `OfferServiceProvider`,
  traductions ; tests `BookingThreadTest`. Rien dans l'app (formulaire en panneau et entrées servies du menu déjà gérés).
- **Tranché par** : l'humain.
