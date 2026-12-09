Remplacée en partie par : 2026-12-09-icone-utilisateur.md

# `2026-12-09` — Dans les messages, les initiales d'un utilisateur viennent de son nom d'utilisateur

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « pour les messages utiliser les initiales sur le champ
  name pour les utilisateurs ».
- **Ce qui est retenu** : sur les cartes de « Messages » et dans le fil d'une conversation, les initiales d'un utilisateur
  (quand sa photo n'est pas montrée) viennent de son nom d'utilisateur (`name`, à défaut son prénom : le nom affiché),
  plus de son prénom et de son nom : « demo.visiteur1 » donne « DV ». Ailleurs (membres d'un partenaire, calendrier),
  rien ne change. « Administrateur » garde « A ».
- **Décidé seul** : la première lettre des deux premiers mots du nom, un mot étant une suite de lettres (les points,
  tirets et chiffres séparent) ; en majuscules (`ActorData::nameInitials`). La même règle pour le nom d'un partenaire sur
  la carte d'un groupe (« Serrurier 237 » donne « S »).
- **Portée** : web (module Notification, `ActorData::forNotification`, qui ne sert plus qu'aux conversations). App : aucun
  changement.
- **Tranché par** : l'humain
