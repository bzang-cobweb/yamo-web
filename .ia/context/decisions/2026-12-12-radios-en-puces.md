# `2026-12-12` — Messages : « Concerne » en puces, une seule choisie

- **Type** : décision
- **Question posée** : « messages filtres le filtre concerne faire le carousel mais qui agissent comme radio button »
  (humain, chat du 2026-12-12).
- **Décision** : le filtre « Concerne » des messages n'est plus une liste déroulante : ses options sont des puces sur
  une ligne qui défile, comme « Sujet », mais une seule est choisie à la fois. Toucher une autre puce déplace le choix,
  toucher la puce choisie la retire (aucune : tous les messages).
- **Mécanisme** : des boutons radio affichés en puces, `Field::radio(...)->inChips()`, servis avec `display: chips` ;
  l'app les dessine avec la rangée des puces à choix multiples (`ChipRow`). Réutilisable pour tout autre choix unique.
- **Portée** : serveur (`Field`, `ConversationListing`, tests) et app (`ChipsField`, `RadioField`, type, tests).
- **Tranché par** : humain.
