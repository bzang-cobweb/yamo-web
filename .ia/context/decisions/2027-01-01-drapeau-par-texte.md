# `2027-01-01` — Un drapeau par texte remplace le menu ⋮ d'un avis

- **Type** : décision
- **Demande de l'humain** : « ne faut-il pas remplacer le menu 3 petits points des avis en mettant simplement une icône pour signaler et voir le signalement ? », puis « Un drapeau par texte » ; « pour signaler ou voir un signalement d'une réponse mettre le drapeau en haut à droite de la réponse partout », « Avis du client: mettre drapeau et enlever signaler ».
- **Ce qui est retenu** : un petit drapeau à droite de l'avis, un autre à droite de la réponse : vide, il signale ; plein et coloré, il ouvre « Voir mon signalement ».
- **Motif** : un menu d'une seule entrée demandait un toucher de trop et ne disait pas ce qui était déjà signalé.
- **Corollaires** : un avis ouvert a les mêmes drapeaux, celui de l'annonceur compris, sans lien écrit ; une ligne qui n'ouvre rien n'est plus un seul bloc pour un lecteur d'écran, sinon le drapeau y serait inatteignable.
- **Portée** : `ReviewReport`, `ListItem::quoteAction()` et `replyAction()`, `ReviewIcon` (app).
- **Tranché par** : l'humain.
