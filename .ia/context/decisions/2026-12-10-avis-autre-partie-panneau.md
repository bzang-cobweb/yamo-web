# `2026-12-10` — Depuis la réservation, l'avis de l'autre partie s'ouvre aussi en panneau

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « depuis la réservation voir aussi l'avis de l'hôte ».
- **Décision** : sur la page de la réservation, le bloc « Avis du propriétaire » (chez le voyageur) et « Avis du
  membre » (chez l'hôte), une fois lisible, ouvre le panneau d'« Avis sur vous » (`offer.review.show`, `.received`) :
  l'auteur en tête, le séjour, la note, la date et le commentaire en entier. Encore caché (à l'aveugle), il reste une
  simple ligne.
- **Motif** : la demande ; le même panneau que depuis « Avis ».
- **Portée** : serveur seulement (`BookingSpaceMenu::otherReview`).
- **Tranché par** : l'humain.
