# `2026-12-09` — Dans une conversation, le statut flotte sans fond

Remplace (en partie) : 2026-12-04-encadre-flottant.md (le fond derrière le statut flottant)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « dans le fil enlever le background derrière le statut
  flottant », puis « mettre un peu d'espace au-dessus du statut ».
- **Ce qui est retenu** : en haut de la page d'une conversation (une demande, un abonnement, un partenaire), la pastille
  du statut flotte seule au-dessus des messages, sans fond derrière elle : le serveur la sert `filled: false`
  (`StatusBox`), et l'app ne met plus le fond de la page derrière un encadré du haut servi sans fond. Un peu d'air
  au-dessus : 8 points sous la barre du haut (au lieu de 0).
- **Décidé seul** : un encadré du haut sans `filled` servi (une ancienne page) garde le fond de la page.
- **Portée** : web (`StatusBox`) ; app (`DetailBoxes`), modification demandée par l'humain.
- **Tranché par** : l'humain
