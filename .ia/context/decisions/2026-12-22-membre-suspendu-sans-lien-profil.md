# `2026-12-22` — Membre suspendu : plus aucun lien vers son profil

- **Type** : décision
- **Question posée** : « Page d'un membre suspendu enlever partout le lien qui mène au profil » (humain, chat du 2026-12-22).
- **Décision** : le nom d'un membre suspendu s'affiche sans lien partout : fiche de ses annonces, pages des réservations,
  messages, avis, membres d'un partenaire. Réactivé, les liens reviennent.
- **Gardé** : depuis une réservation acceptée et pas terminée, « Client » ou « Annonceur » ouvre encore son panneau, pour son
  téléphone (contrat 2026-12-22-suspension-et-reservations) ; ce panneau n'a pas « Voir le profil ».
- **Motif** : le lien menait à « Ce profil n'est plus disponible. »
- **Portée** : `ActorData::link`, `Booking::opensMember`, `OfferDetailResource`, `BookingSpaceMenu`,
  `BookingThreadDetailsService`. Serveur seulement.
- **Tranché par** : humain ; l'exception du séjour en cours est une proposition, dans la suite du contrat.
