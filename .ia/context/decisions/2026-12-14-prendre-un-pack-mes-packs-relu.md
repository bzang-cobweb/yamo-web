# `2026-12-14` — « Prendre un pack » ; « Mes packs » relu au retour de « Tarifs »

- **Type** : décision
- **Question posée** : retours de l'humain sur « Mes packs » après le contrat 2026-12-14-acheter-un-pack.
- **Réponse de l'humain** : « mes packs n'est pas rafraichit quand je prends un pack » ; « renommer acheter un pack par
  prendre un pack ».
- **Ce qui est retenu** :
  - « Acheter un pack » devient « Prendre un pack » (fr), « Take a pack » (en), « Paket nehmen » (de) ; le texte de
    « Mes packs » vide aussi (« prenez-en un depuis « Tarifs » »).
  - App : une liste servie ouverte dans un panneau par le menu ⋮ du haut (« Tarifs » depuis « Mes packs ») relit la
    liste qui l'a ouverte quand elle se ferme, à la croix ou après un envoi (`ProfileListScreen`, comme le panneau d'une
    action). Changement générique de l'app, demandé par l'humain (le défaut ne pouvait pas se corriger côté serveur).
- **Motif** : le pack pris ne se voyait pas dans « Mes packs » sans revenir en arrière.
- **Portée** : toutes les listes servies dont le menu ⋮ ouvre une liste en panneau.
- **Corollaires** : nécessite une nouvelle version de l'app (non déployée).
