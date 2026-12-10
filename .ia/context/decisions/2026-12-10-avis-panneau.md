# `2026-12-10` — Une carte d'avis s'ouvre en panneau, comme sur Booking.com

Remplace en partie : 2026-12-10-avis-une-ligne.md (le texte en entier sur la page de la réservation)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « ok faire comme booking en l'ouvrant dans un panel qui a
  une hauteur limitée », puis « et pour le card avis à donner ? ».
- **Décision** : dans « Avis », toucher une carte ouvre un panneau à la hauteur de son contenu, titré de l'offre, sans
  quitter la liste :
  - **Vos avis** : tant que l'avis se modifie encore (pas figé, décision 2026-12-08-avis-figes-une-fois-les-deux-donnes),
    son formulaire « Modifier mon avis », comme son bloc sur la page de la réservation (l'humain, le 2026-12-10 :
    « vos avis pourquoi je ne peux pas éditer l'avis… ? ») ; figé, l'avis en entier (`offer.review.show`,
    `?record=<demande>.given`) — « Votre avis », le séjour, la note « x / 5 », « Donné le », le commentaire ; en lecture
    seule, sans bouton ni compteur de caractères ;
  - **Avis sur vous**, lisible : le même panneau (`.received`), l'auteur en tête (photo, nom) et le séjour dessous ;
    encore caché (à l'aveugle) : la carte mène toujours à la réservation, le panneau répond 404 ;
  - **Avis à donner** : le formulaire de l'avis (`offer.review` ou `offer.booking.review-guest`, le lien de
    `BookingSpaceMenu::reviewButton`) ; envoyé, le panneau se ferme et la liste est relue.
- **Motif** : lire ou donner un avis sans perdre sa place dans la liste, comme les plateformes de location ; la page
  de la réservation reste accessible depuis elle.
- **Portée** : serveur seulement (panneau `form` déjà connu de l'app) ; `ReviewShowForm`, `MyReviewsListing::item`.
- **Corollaires** : la règle de lecture reste `BookingSpaceMenu::readsOtherReview`, la règle du bouton
  `reviewButton`, celle du formulaire `reviewForm` (via `reviewFormLink`) ; un compte sans lien avec la demande reçoit 404.
- **Tranché par** : l'humain (panneau, formulaire direct pour « Avis à donner » : ma lecture de « et pour le card avis à
  donner ? »).
