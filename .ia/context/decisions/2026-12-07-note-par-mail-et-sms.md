# `2026-12-07` — Le membre noté est prévenu par e-mail et SMS seulement, rien dans l'onglet

Remplace (en partie) : 2026-12-07-noter-le-membre.md (la notification `MemberRated` dans l'onglet)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « quand on notifie un membre qu'il a été noté cela doit
  juste se faire par mail et/ou par sms (selon ses réglages) pas de notification en base de données ».
- **Ce qui est retenu** :
  - **Les canaux.** `MemberRated` ne part plus que par les canaux du membre (`notificationChannels()` : e-mail et/ou
    SMS vérifiés, selon ses réglages), sans `database` : ni carte ni pastille dans l'app.
  - **Le reste du code.** `toArray()` et le « qui agit » sont retirés, avec les textes `notify.title` et
    `notify.link`.
- **Notifications push** : l'humain a ajouté « et par notification push aussi, quand ce sera mis en place ». Le push
  n'existe pas encore : ni jeton d'appareil ni canal d'envoi. Quand il sera en place, `MemberRated` partira aussi en
  push, selon les réglages du membre.
- **Motif** : la demande.
- **Corollaire** : sans e-mail ni téléphone vérifié, ou avec ces canaux coupés dans ses réglages, le membre n'est pas
  prévenu. Il voit sa note sur sa page.
- **Portée** : web (`MemberRated`, textes, `MemberRatingApiTest`). Rien dans l'app.
- **Tranché par** : l'humain
