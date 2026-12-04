# `2026-12-04` — Un auteur sans page n'est pas un lien

- **Type** : décision
- **Complète** : 2026-12-04-acteur-administrateur.md, 2026-11-22-carte-notification-lien-expediteur.md
- **Question posée** : remarqué sur la carte : « Administrateur » s'affichait en couleur de lien sans rien ouvrir ;
  proposé de l'afficher en texte ; l'humain, dans le chat, le 2026-12-04 : « Oui, fais-le ».
- **Ce qui est retenu** : sur la carte d'une notification et dans les bulles de son fil, le nom de l'auteur n'est un lien
  (couleur, rôle, toucher) que si le serveur lui donne une page (`actor.link` non vide) ; sinon, un texte en gras ; toucher
  la carte l'ouvre toujours. Un compte du back-office (« Administrateur ») n'a pas de page.
- **Motif** : un lien qui n'ouvre rien fait croire à une panne.
- **Portée** : app : `NotificationsScreen`, `NotificationConversation` ; test `NotificationsScreen.test`. Rien sur le
  serveur. Une app pas encore redéployée garde « Administrateur » en couleur de lien.
- **Tranché par** : l'humain.
