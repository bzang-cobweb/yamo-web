Remplacée en partie par : 2026-12-09-sans-notifications-execution.md

# `2026-12-08` — Deux onglets : « Messages » pour les conversations, « Notifications » pour les alertes

Remplace (en partie) : 2026-12-08-contrat-conversations.md (point 4 : une carte par conversation dans « Notifications »,
option A)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « je ne comprends pas comment on va afficher la liste des
  notifications en mixant notifications et conversations ? », « je ne suis pas convaincu que c'est la bonne solution de
  mixer », puis « ok pour les deux onglets, mets à jour le contrat ».
- **Ce qui est retenu** : un nouvel onglet « Messages » (une carte par conversation, badge des non lues) et un onglet
  « Notifications » réduit aux alertes (étapes, invitations d'avis, rappels, invitation d'un partenaire). Un message
  n'écrit rien dans `notifications` (e-mail et/ou SMS seulement) ; une étape écrit une ligne `event` dans la conversation
  et une alerte.
- **Motif** : une conversation se relit, une alerte se lit une fois ; chaque liste fait une seule chose, sans requête
  combinée ; l'usage des applications de location.
- **Portée** : web et app (onglet « Messages », badge, écran `/conversations/[uuid]`) : modification de l'app accordée.
- **Tranché par** : l'humain
