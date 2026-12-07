# `2026-12-07` — Le propriétaire note le membre ; la page d'un membre montre ses deux notes

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 :
  - « il faut aussi qu'un membre puisse noter un propriétaire et un propriétaire un membre et mettre ces deux
    informations dans deux lignes. la ligne sur la note du propriétaire ne s'affiche que si le membre est aussi
    propriétaire » ;
  - puis « la note du propriétaire c'est la moyenne de ses offres » ;
  - « le propriétaire note le membre pas besoin de notifier le propriétaire. par contre on notifie le membre si le
    propriétaire le note » ;
  - à la question des visites : « Visites aussi ».
- **Ce qui est retenu** :
  - **Noter le membre.** Une fois une demande terminée sur une de ses offres, séjour ou visite, le propriétaire note
    le membre :
    - une note de 1 à 5 au dixième, comme un avis, et un commentaire facultatif ;
    - une note par demande (table `member_ratings`, modèle `MemberRating`) ;
    - modifiable pendant le délai des avis, puis figée.
  - **Le formulaire.** `offer.booking.rate-member` (`?record=` la demande), envoyé à
    `PUT /api/v1/bookings/{booking}/member-rating`. Le droit `rateMember` :
    - pas son offre : 404 ;
    - pas terminée, ou sa propre demande : 403 ;
    - note figée : 403.
  - **L'entrée.** Le menu ⋮ de la page d'une demande terminée, chez le propriétaire : « Noter le membre », puis
    « Modifier ma note ». Le propriétaire n'est ni invité ni prévenu.
  - **Le membre est prévenu à la première note** (`MemberRated`) :
    - dans l'onglet, par e-mail et par SMS selon ses canaux ;
    - le texte : « awa.n vous a donné la note de 4,5/5 après votre séjour à « Studio » (…) » (visite : « après votre
      visite de ») ;
    - qui agit : le propriétaire ; le bouton « Voir mon profil » ouvre sa page.
  - **La page d'un membre**, après « Séjours » :
    - « Note comme voyageur » : la moyenne des notes des propriétaires, « 4,5 (3) » ;
    - « Note comme propriétaire » : la moyenne des avis sur ses offres ;
    - chacune ne s'affiche que s'il y en a au moins une : la seconde ne paraît donc que chez un propriétaire.
- **Motif** : la demande.
- **Décidé seul** :
  - **Les visites d'une offre à vendre** se notent aussi : on juge le visiteur, pas l'offre.
  - **Pas de notification à une modification.**
  - **Les libellés** : « Note comme voyageur » / « Note comme propriétaire » (en « Rating as a guest / host »,
    de « Bewertung als Gast / Gastgeber »).
  - **La moyenne** : au dixième, avec la virgule sauf en anglais.
- **Question laissée ouverte** : le propriétaire n'est pas prévenu quand un membre donne son avis sur son offre
  (rien n'existe aujourd'hui).
- **Portée** :
  - web : migration, `MemberRating`, `Booking::memberRating`, `BookingPolicy::rateMember`, `BookingRateMemberForm`,
    `MemberRatingRequest`, `BookingController::rateMember`, `MemberRated`, `BookingThreadDetailsService`,
    `MemberProfile`, textes fr/en/de, `MemberRatingApiTest` ;
  - rien dans l'app : formulaire, menu et lignes passent par les capacités existantes.
- **Tranché par** : l'humain (règles) ; session (détails ci-dessus)
