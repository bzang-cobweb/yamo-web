# `2026-12-05` — « Nouveau membre » est écrit tout de suite dans le fil

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « pourquoi ce message vient après le message bonjour tout
  le monde ? » ; réponse : un message est écrit tout de suite, « Nouveau membre » passait par la file ; proposition de
  l'écrire tout de suite ; réponse : « oui, fais-le ».
- **Ce qui est retenu** : `PartnerMemberJoined::viaConnections()` écrit l'onglet (`database`) tout de suite, comme
  `PartnerMessageReceived` ; e-mail et SMS restent en file. Sa bulle précède toujours ce que le nouveau membre écrit
  après avoir accepté.
- **Motif** : le fil se lit dans l'ordre des faits, même si la file prend du retard.
- **Limite connue** : le fil classe à la seconde, puis par identifiant (aléatoire) ; deux notifications de la même
  seconde peuvent s'inverser. Non traité ici.
- **Portée** : `PartnerMemberJoined`, `PartnerInvitationTest` (vraie file, la bulle avant le message écrit une seconde
  plus tard).
