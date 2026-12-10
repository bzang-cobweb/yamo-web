Remplacée (en partie) par : 2026-12-10-avis-photo-et-regle.md

# `2026-12-10` — La page de la réservation reprend les panneaux d'avis d'« Avis »

Remplace (en partie) : 2026-12-08-avis-formulaires-sans-sous-titre.md (sans sous-titre), 2026-12-07-panneau-membre-titre-type.md
et 2026-12-08-avis-proprietaire-titre.md (la personne dans la barre des formulaires d'avis), 2026-11-26-avis-sans-titre-offre.md

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-10 : « les formulaires donner et modifier votre avis dans la page
  de réservation doit être identique (titre du panel, titre et sous-titre du formulaire) et on ouvre le même panel pour
  voir un avis plus éditable », précisé par « les formulaires dans avis sont ceux qu'on garde. il faut utiliser les
  mêmes dans le détail d'une réservation », puis « dans donner et modifier votre avis mettre les dates en sous-titre ».
- **Décision** : un seul panneau pour son avis, qu'il s'ouvre depuis « Avis » ou depuis le bloc « Votre avis » de la page
  de la réservation :
  - barre : le titre de l'offre (`OfferReviewForm`, `BookingReviewGuestForm`, `ReviewShowForm`) ;
  - titre centré : « Donner / Laisser votre avis », « Modifier votre avis », ou « Votre avis » une fois figé ;
  - sous-titre : le séjour et ses dates (« Séjour du 1 déc. 2026 au 4 déc. 2026 »).
  Figé, le bloc « Votre avis » de la page ouvre le panneau de lecture de « Vos avis » (`offer.review.show`, `.given`) au
  lieu d'être une simple ligne.
- **Motif** : la demande ; un même avis a le même aspect partout.
- **Portée** : serveur seulement.
- **Corollaires** : « Inviter à donner un avis » garde le membre dans la barre et pas de sous-titre ; le bloc « Avis du
  propriétaire / du membre » reste une simple ligne.
- **Tranché par** : l'humain.
