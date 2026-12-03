Remplacée par : 2026-12-03-statut-ligne-entiere.md

Remplace : 2026-11-27-statut-premiere-ligne.md

# `2026-12-03` — Carte à image latérale : le statut avant le titre

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « mes partenaires cards mettre le tag statut avant le
  titre » ; proposition : la pastille en tête de la colonne de droite, juste au-dessus du nom, à côté du logo (autre
  lecture : sur la ligne du nom) ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** : sur une carte à image latérale (« Mes partenaires »), la pastille du statut (« En ligne »,
  « En validation ») n'est plus seule sur la première ligne de la carte : elle est en tête de la colonne de droite,
  avant le nom, comme sur les autres cartes. La carte ne passe plus en colonne pour elle ; le texte s'arrête avant le
  menu ⋮ qui flotte en haut à droite.
- **Motif** : la demande.
- **Portée** : mobile, `ListItemCard` (`tagsRow` dans le corps pour toutes les cartes, plus de `sideTags`, plus de cas
  dans `isStacked()`, retrait à droite pour le menu), `ProfileListScreen.test.tsx`. Placement fixé côté app depuis
  2026-11-27 ; changé avec l'accord de l'humain (règle `serveur-d-abord`). Redéploiement de l'app nécessaire.
- **Tranché par** : l'humain (accord dans le chat).
