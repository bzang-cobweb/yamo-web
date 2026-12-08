# `2026-12-08` — Page d'une demande : l'avis de l'autre partie, et « Inviter à donner un avis » dans son bloc

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « ajouter le bloc Avis du membre pour le propriétaire
  (avec un lien inviter à laisser un avis si ce n'est pas encore fait) et Avis du propriétaire pour un membre ».
- **Ce qui est retenu** : sur `booking.{id}`, après « Votre avis » et avant « Discussion » :
  - chez le propriétaire, « Avis du membre (note) » et son commentaire, à lire ; tant que le membre ne l'a pas donné et
    peut être invité (`canInviteReview`), le bloc « Avis du membre » ouvre « Inviter à donner un avis » dans un
    panneau ; sinon pas de bloc. « Inviter à donner un avis » quitte le menu ⋮ ;
  - chez le membre, « Avis du propriétaire (note) » et son commentaire, à lire, seulement une fois donné.
- **Décidé seul** : pas de double aveugle (chacun voit l'avis de l'autre dès qu'il est donné, même sans avoir donné le
  sien) ; libellé du lien repris de l'existant (« Inviter à donner un avis »).
- **Motif** : la demande.
- **Portée** : web seulement (`BookingSpaceMenu::otherReview`, `actions` ; traductions fr/en/de). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat)
