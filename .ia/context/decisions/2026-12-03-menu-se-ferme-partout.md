# `2026-12-03` — Le menu ⋮ se ferme au toucher n'importe où, sur tous les écrans

- **Type** : décision
- **Complète** : 2026-11-24-menu-se-ferme-au-toucher.md
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « le menu ne se ferme pas si on clique ailleurs. Déjà eu
  ce problème valider que ça marche partout ».
- **Constat** : chaque écran fermait le menu à sa façon ; sur la page des messages, le contenu (zone fixe, messages)
  passait au-dessus du fond qui devait le fermer ; sur les listes, seule la zone de la liste le fermait, pas la barre du
  haut, la barre du bas ni le bouton du pied.
- **Ce qui est retenu** : `DropdownMenu` pose ses entrées ouvertes dans une fenêtre transparente par-dessus tout l'écran
  (`Modal`), sous le bouton (mesuré à l'ouverture) ; un toucher n'importe où ailleurs ne fait que fermer le menu ; une
  entrée le ferme puis s'exécute ; le bouton retour d'Android le ferme. Valable pour tous les menus ⋮ (cartes, barre
  d'une liste, page d'une notification). Le fond propre à la page d'une notification est retiré.
- **Motif** : un seul endroit, le même comportement partout.
- **Portée** : app (`DropdownMenu`, `NotificationDetailScreen`, `DropdownMenu.test.tsx`). Redéploiement de l'app.
- **Tranché par** : l'humain (demande dans le chat) ; la fenêtre par-dessus l'écran : décidé seul.
