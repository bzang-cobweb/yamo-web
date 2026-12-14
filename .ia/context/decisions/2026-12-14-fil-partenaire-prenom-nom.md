# `2026-12-14` — Fil d'un partenaire : « Prénom Nom » plutôt que le nom d'utilisateur

- **Type** : décision
- **Question posée** : « fil partenaire afficher prénom nom au lieu du username » (humain, chat du 2026-12-14).
- **Décision** : dans une conversation de groupe (le fil d'un partenaire), l'auteur d'un message ou d'une étape
  s'affiche « Prénom Nom », comme ailleurs entre membres d'un partenaire (décision 2026-12-07-nom-affiche-membre) ; de
  même dans l'en-tête de la carte du fil dans « Messages ». Les autres fils gardent le nom d'utilisateur.
- **Mécanisme** : `ActorData::forNotification(..., fullName: true)`, sans prénom ni nom le nom d'utilisateur.
- **Portée** : serveur — `ActorData`, `ConversationPage`, `ConversationListing`, test. Aucun changement d'app.
- **Tranché par** : humain.
