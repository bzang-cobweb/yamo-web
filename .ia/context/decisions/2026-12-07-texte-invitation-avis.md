# `2026-12-07` — Invitations d'avis : « Votre séjour du … au … à « … ». »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « "Votre séjour du xxx au xxx à xxxx" tout ce texte doit
  être visible sur le card de la notification ».
- **Ce qui est retenu** :
  - **Invitation du membre** : « Votre séjour du 29 nov. 2026 au 2 déc. 2026 à « Maison meublée à Bastos ». » (en
    « Your stay from … to … at “…”. », de « Ihr Aufenthalt vom … bis … in „…“. »).
  - **Invitation du propriétaire**, dans le même ordre : « Le séjour de lea.m du … au … à « … ». ».
  - **Ce qui disparaît du texte** : « est terminé. Laissez un avis. » et « Donnez-lui une note. ». Le titre (« Votre
    avis », « Noter le membre ») et le bouton le disent déjà.
  - **E-mail et SMS** : ils reprennent le même texte ; l'e-mail garde sa ligne « Ouvrez l'app… ».
- **Motif** : la demande. Un texte plus court, qui tient sur la carte.
- **Reste à trancher** : l'app coupe le texte d'une carte à 80 caractères (`NOTIFICATION_CARD_MAX`, décision
  2026-11-26-cartes-notifications-tronquees). Avec un titre d'offre long, la fin serait coupée. Un changement de l'app
  est proposé à l'humain.
- **Portée** : web (textes fr/en/de, `InviteReviewsCommandTest`). Les notifications déjà enregistrées gardent leur
  ancien texte ; la base locale a été réinitialisée.
- **Tranché par** : l'humain (demande)
