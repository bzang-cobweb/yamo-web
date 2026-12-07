# `2026-12-07` — Après un séjour terminé, deux invitations : au membre et au propriétaire ; type « Avis »

Remplace (en partie) :
- 2026-12-07-noter-le-membre.md (« Visites aussi » : une visite ne se note plus) ;
- 2026-11-22-invitation-avis.md (l'invitation après une visite).

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « revenir sur ma décision, on va juste envoyer des
  invitations d'avis pour un séjour terminé. le système va donc envoyer une notification reviews au membre et une autre
  au propriétaire (table notifications et canaux ouverts) donc un nouveau groupe de notifications à ajouter dans le menu
  d'une offre ».
- **Ce qui est retenu** :
  - **La tâche du matin** (`booking:invite-reviews`), pour un **séjour** terminé depuis 7 jours au plus, envoie une
    seule fois par demande deux invitations :
    - **au membre** : donner son avis sur le logement (`BookingReviewInvitation`), sauf s'il l'a déjà donné ;
    - **au propriétaire** : noter le membre (`MemberRatingInvitation`), sauf s'il l'a déjà noté. Une nouvelle colonne
      `bookings.rating_invited_at` la garde. La carte a pour titre « Noter le membre » et dit « Le séjour de lea.m à
      « Studio » (…) est terminé. Donnez-lui une note. ». Qui agit : le membre. Le bouton « Noter le membre » ouvre le
      formulaire.
  - **Les canaux** : chaque invitation va dans l'onglet (table `notifications`) et part par les canaux ouverts du
    destinataire (e-mail, SMS).
  - **Un nouveau type « Avis »** (`OfferNotificationFilter::REVIEW`, « Reviews », « Bewertungen »), sans statut, regroupe
    les deux invitations.
  - **La page d'une offre** a une nouvelle entrée « Avis » après « Messages ». Elle ouvre ses notifications de ce type,
    l'offre et le type étant fixés, et indique ses non lues en deuxième ligne.
  - **Plus de visites** :
    - pas d'invitation après une visite ;
    - « Noter le membre » est refusé (403) et absent du menu pour une visite ;
    - « Inviter à donner un avis » est réservé aux séjours.
- **Corrigé ensuite** (remarques de l'humain : « quand j'effaces toutes les filtres j'ai toute les notifications »,
  « le type notification avis n'apparaît pas dans les filtres ») :
  - « Avis » fait maintenant partie des types qu'une page d'offre fixe (`fixedType`) : « Effacer » le garde, et
    l'écran s'intitule « Avis » ;
  - « Avis » s'ajoute aussi aux types proposés dans « Mes offres » et sur la page d'une offre (`scope`).
- **Motif** : la demande.
- **Décidé seul** :
  - Les deux invitations sont indépendantes. Un membre qui a déjà donné son avis n'est pas invité, mais le
    propriétaire l'est quand même, et inversement.
  - « Vous avez été noté » reste par e-mail et SMS seulement (décision 2026-12-07-note-par-mail-et-sms).
  - L'avis sur un logement après une visite reste permis s'il est donné de soi-même : seule l'invitation disparaît
    (`OfferPolicy::review` inchangé).
- **Portée** :
  - Web : migration, `MemberRatingInvitation`, `InviteReviewsCommand`, `OfferNotificationFilter`, `OfferSpaceMenu`,
    `Booking`, `BookingPolicy::rateMember`, `BookingThreadDetailsService`, textes fr/en/de, tests.
  - Rien dans l'app.
- **Tranché par** : l'humain (règles) ; session (détails ci-dessus)
