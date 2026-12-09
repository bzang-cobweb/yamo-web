# `2026-12-09` — Hors d'un groupe, une icône d'utilisateur au lieu des initiales

Remplace (en partie) : 2026-12-09-messages-initiales-nom.md (les initiales d'un utilisateur, hors d'un groupe)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « mettre dans les cards et dans le fil : si ce n'est pas un
  groupe, mettre une icône utilisateur au lieu des initiales ».
- **Ce qui est retenu** : dans une conversation qui n'est pas un groupe (une demande, ses avis, un échange sur une offre,
  l'abonnement d'une offre), un utilisateur sans photo montrée a une icône d'utilisateur, sur sa carte de « Messages »
  comme dans le fil : le serveur sert des initiales vides, et l'app montre l'icône quand il n'y a ni photo ni initiales
  (`Avatar`, règle générale). Dans un groupe, les initiales du nom d'utilisateur restent ; la carte d'un groupe garde
  celles du partenaire sans logo (confirmé par l'humain : « Keep initials »).
- **Décidé seul** : « Administrateur » garde son « A » partout (ce n'est pas un utilisateur) ; la page d'une conversation
  sert `group` d'après `is_group` et non plus d'après le nombre de participants (l'app ne le lisait pas).
- **Portée** : web (`ActorData::forNotification`, `ConversationListing`, `ConversationPage`) ; app (`Avatar`),
  modification demandée par l'humain.
- **Tranché par** : l'humain
