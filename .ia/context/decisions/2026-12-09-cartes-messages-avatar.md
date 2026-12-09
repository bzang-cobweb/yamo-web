Remplacée en partie par : 2026-12-09-cartes-messages-expediteur.md

# `2026-12-09` — Une carte de « Messages » montre l'autre partie : sa photo ou ses initiales

Complète : 2026-12-09-cartes-messages-sans-image.md

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « add a small photo or initital (according to photo
  privacy) before sender name », puis, au simulateur : « the photo is too big. put photo, sender name and date below
  username in the same row. and message in the next row ». Disposition présentée : ligne 1 la photo (32 points), le nom
  et la date ; ligne 2 l'offre en gris ; ligne 3 le message. Réponses : « Between, in grey (Recommended) » et
  « Approve » (modification de l'app). Puis : « put the date below member name ».
- **Ce qui est retenu** : quand le titre d'une carte de « Messages » est une personne (une demande, un échange sur une
  offre : l'autre partie), sa photo ronde à gauche si elle la montre (`publicAvatarUrl`, sa confidentialité de photo),
  sinon ses initiales ; un compte du back-office est « Administrateur », sans photo (`ActorData::forNotification`). Les
  cartes dont le titre est un sujet (un partenaire, « Abonnement ») restent sans avatar. Disposition : la photo en petit
  (32 points), à sa droite le nom et, dessous, la date ; la ligne grise (l'offre) dessous ; le dernier message et ses non lues
  sur la ligne suivante. Le serveur la demande par `ListItem::avatar(…, inline: true)` (`image_layout: avatar_inline`) ;
  l'app la dessine (`ListItemCard`), capacité générique accordée.
- **Portée** : web (modules Conversation, Offer ; `packages/form`) ; app (`ListItemCard`).
- **Tranché par** : l'humain
