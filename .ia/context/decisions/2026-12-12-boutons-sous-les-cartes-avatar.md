# `2026-12-12` — Cartes à la photo à côté du nom : les boutons sur leur propre ligne

- **Type** : décision
- **Question posée** : « période passées bouton laisser votre [avis] doit être sur sa ligne en dessous » (humain, chat
  du 2026-12-12) ; changement de l'app accepté par l'humain (« Yes, change the app »), le serveur n'ayant pas de réglage
  pour la place des boutons.
- **Décision** : dans l'app, une carte `image_layout: avatar_inline` (réservations reçues, messages…) qui a des boutons
  passe en colonne : ses boutons sur leur propre ligne, sous le contenu, à droite. Sans bouton, rien ne change.
- **Motif** : la demande ; à côté du texte, le bouton serrait la ligne des dates.
- **Portée** : app (dépôt mobile) — `ListItemCard.isStacked`, test `ProfileListScreen.test.tsx`. Règle générique, sans
  nouveau champ servi (règle du projet serveur-d-abord : présenté à l'humain, accepté).
- **Corollaires** : les cartes du calendrier avaient déjà leurs boutons dessous (pleine largeur) : inchangées.
- **Tranché par** : humain.
