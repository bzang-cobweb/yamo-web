# Conversations d'un signalement : « Entre eux seulement » par défaut, fils avec l'équipe derrière un filtre

- **Date** : 2026-12-20
- **Type** : décision
- **Tranché par** : l'humain (« l'option 2 », chat du 2026-12-20)
- **Complète** : 2026-12-20-conversations-signalees-contrat.md

## Décision

L'onglet « Conversations » d'un signalement a un filtre « Avec qui » :
- « Entre eux seulement » (par défaut) : les conversations sans l'équipe Stay parmi les participants, soit leurs
  échanges directs (réservations, questions sur une annonce) ;
- « Avec l'équipe Stay » : les fils où l'équipe participe (validation d'un partenaire qu'ils administrent ensemble,
  abonnement d'un pack) ;
- « Toutes ».

Tous restent lisibles depuis le signalement.

## Motif

Les fils avec l'équipe ne sont pas un échange entre les deux membres : ils y figurent parce qu'ils administrent le même
partenaire. En local, ils font la moitié des lignes (11 sur 22), sans aucun message, et noient les échanges utiles. Ils
restent accessibles parce que le membre de l'équipe qui traite le signalement n'a pas forcément accès au compte
« équipe », et qu'une dispute entre co-administrateurs peut s'y trouver.

## Portée

Le critère est le rôle `team` d'un participant (posé par `Partner` et `HasSubscriptions`).

## Corollaires

Un nouveau type de fil avec l'équipe tombe de lui-même dans « Avec l'équipe Stay » s'il donne ce rôle à l'équipe.
