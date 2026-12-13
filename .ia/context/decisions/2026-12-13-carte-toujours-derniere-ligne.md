# `2026-12-13` — Cartes de « Messages » : toujours une dernière ligne, l'administrateur compris

Remplace (en partie) : 2026-12-09-carte-derniere-ligne-message.md (« une étape sans texte n'a pas de dernière ligne »)

- **Type** : décision
- **Question posée** : « pourquoi le message de l'administrateur "c'est demain" ne s'affiche pas ? » puis « toujours
  afficher tous les messages (première ligne tronquée) même les messages de l'administrateur » (humain, chat du
  2026-12-13).
- **Constat** : le rappel est une étape sans texte ; la carte ne citait que le texte envoyé, sa dernière ligne restait vide.
- **Décision** : la dernière ligne d'une carte est le texte du dernier message ; sans texte (une étape : le rappel
  « C'est demain », « Réservation de visite acceptée »…), le nom de l'étape, comme dans le fil. L'app la coupe toujours
  à la largeur de la carte.
- **Décidé seul** : sur la carte d'un groupe, qui dit déjà « l'auteur : l'étape », le nom de l'étape ne se répète pas
  dessous ; il y vient quand la carte sert sa propre ligne (un abonnement).
- **Portée** : serveur — `ConversationListing::item`, test.
- **Tranché par** : humain.
