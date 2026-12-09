# `2026-12-09` — Le message cité sur une carte s'affiche vraiment en italique

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « mettre le message en italique ».
- **Ce qui est retenu** : le message cité sur une carte (la dernière ligne d'une carte de « Messages », le mot d'une
  demande) s'affiche en italique. Le style le demandait déjà (`fontStyle: 'italic'`), mais l'app ne chargeait que les
  fichiers droits de Nunito : iOS n'a pas d'italique calculé pour une police chargée, le texte restait droit. L'app
  charge maintenant les fichiers italiques des cinq graisses, et `fontFamilyFor(graisse, style)` donne le fichier
  italique quand le style le demande, pour tout texte de l'app.
- **Décidé seul** : corriger la règle générale (tout `ThemedText` en italique) plutôt que la seule carte.
- **Portée** : app (`theme.ts`, `themed-text.tsx`, `_layout.tsx`), modification demandée par l'humain. Web : aucun
  changement.
- **Tranché par** : l'humain
