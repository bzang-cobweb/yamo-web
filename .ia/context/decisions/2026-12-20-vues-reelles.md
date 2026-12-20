# Une vue = la carte est apparue à l'écran

- **Type** : décision
- **Date** : 2026-12-20
- **Tranché par** : humain, chat du 2026-12-20 (« oui, compter ce qui est vraiment vu », « mais ajouter apparition si dans le carousel de l'accueil », « Valider le contrat », « recherche meme chose que les vues des carousels »)
- **Contrat** : specs/2026-12-20-vues-reelles.md

## Décision

Une vue d'une annonce ou d'un partenaire ne se compte plus quand le serveur envoie sa carte, mais quand l'app la voit
apparaître à l'écran : au moins la moitié de la carte pendant une seconde, une fois par carte et par affichage de
l'écran. Partout où des vues se comptaient : carrousels des régions et bloc « À la une » de l'accueil, carrousel des
partenaires, recherche des annonces et page « Partenaires ». Le serveur sert, avec chaque liste ou carrousel, où
signaler les cartes vues ; l'app les envoie par lots. Les compteurs et leurs règles restent (zones, propriétaire, période).

## Motif

Une carte hors de l'écran (au bout d'un carrousel) comptait une vue : le chiffre ne disait pas qui avait vu l'annonce,
alors qu'il sert à vendre « À la une » et « En vedette ».

## Portée et corollaires

- Nouvelle capacité générique de l'app (accord donné par la validation du contrat).
- Une app qui ne signale rien ne compte plus de vues (accepté : l'app n'est pas déployée).
- Les chiffres déjà comptés restent.
