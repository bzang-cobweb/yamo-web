Remplacée (en partie) par : 2026-12-11-avis-d-une-offre-comme-la-liste.md

# `2026-12-07` — « Avis » de la page d'une offre : ses séjours terminés ; sur la page d'un séjour, son avis

Remplace (en partie) : 2026-12-07-invitations-avis-sejour.md (« Avis » de la page d'une offre ouvrait les
notifications d'avis), 2026-12-07-noter-le-membre.md (« Noter le membre » dans le menu ⋮, ses libellés)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « Pour un propriétaire : détail offre avis affiche la
  liste des demandes terminées de type séjour. le détail affiche la demande et un bouton laisser votre avis si ce
  n'est pas encore fait autrement un bouton modifier votre avis. Si l'avis est déjà donné on l'affiche sur la page ».
- **Ce qui est retenu** :
  - **« Avis » de la page d'une offre** ouvre la liste des réservations reçues (`offer.bookings.received`), filtrée
    sur l'offre et sur ses **séjours terminés** (filtre caché `reviews=1`) :
    - titre « Avis » ;
    - sous les filtres, « 2 séjours terminés » ;
    - ni statut, ni période, ni type à choisir ;
    - en deuxième ligne du lien, « 1 avis à donner » tant qu'un séjour n'a pas son avis.
  - **Chaque séjour s'ouvre sur sa page** (son fil, sinon sa page réduite).
  - **La page d'un séjour terminé, chez le propriétaire** :
    - le bouton principal est « Laisser votre avis » (formulaire `offer.booking.review-guest`) tant qu'il ne l'a pas
      donné, puis « Modifier votre avis » tant qu'il est modifiable ;
    - « Écrire » passe en second bouton ;
    - son avis donné s'affiche sous la conversation dans un encadré « Votre avis » (note, étoiles, commentaire,
      date) ;
    - l'entrée du menu ⋮ est retirée.
  - **Les libellés** : « Laisser votre avis » et « Modifier votre avis », aussi pour le titre du formulaire et le
    bouton de l'invitation (en « Leave your review » / « Edit your review », de « Ihre Bewertung abgeben / ändern »).
- **Motif** : la demande.
- **Décidé seul** :
  - L'invitation garde son titre « Noter le membre ».
  - La liste garde son ordre habituel.
  - Son avis figé : plus de bouton, « Écrire » redevient le bouton principal, l'encadré reste.
- **Portée** : web (`ReceivedBookingListing`, `OfferSpaceMenu`, `BookingThreadDetailsService`, textes `guest_review`
  fr/en/de, tests). Rien dans l'app.
- **Tranché par** : l'humain
