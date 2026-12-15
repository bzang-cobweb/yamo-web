# `2026-12-14` — La pastille de statut d'un pack, dans « Mes packs » et sur sa page

- **Type** : décision
- **Question posée** : —
- **Réponse de l'humain** : « mettre les pastille des statut des packs dans mes packs et dans page detail du pack ».
- **Ce qui est retenu** :
  - « Mes packs » : chaque carte porte sa pastille au-dessus du titre (« En cours » vert, « Paiement en attente »
    orange, « Refusé » rouge, « Terminé » gris). Plus « à droite » : une carte avec corbeille (un pack supprimable) ne
    l'affichait pas, la corbeille prenant la droite (constaté dans le simulateur, « toujours pas de pastille statut dans
    liste mes packs »).
  - Page d'un pack (la liste de ses offres) : la même pastille en dernier, sous son titre, son prix, ses places et sa période (`heading.tag`,
    « mettre la pastille en dernier ») ; le statut n'est plus écrit en texte.
  - App : l'en-tête d'une liste servie affiche une pastille `heading.tag` (`label`, `tone`) en dernier, sous ses textes, avec le
    composant des pastilles des cartes, centrée quand l'en-tête l'est. Capacité générique, demandée par l'humain.
- **Motif** : demande de l'humain.
- **Portée** : en-tête des listes servies.
- **Corollaires** : nécessite une nouvelle version de l'app (non déployée).
