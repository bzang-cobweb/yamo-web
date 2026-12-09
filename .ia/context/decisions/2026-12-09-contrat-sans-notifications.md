# `2026-12-09` — Contrat « Plus de table notifications ni d'onglet Notifications », validé

Remplacera, à mesure des étapes : 2026-11-19-contrat-centre-notifications.md,
2026-12-08-onglets-messages-notifications.md (l'onglet « Notifications »), 2026-12-08-conversations-nettoyage.md
(`notification:prune`), 2026-12-08-conversations-lecture-et-bascule.md (la transition par les anciens écouteurs)

- **Type** : décision (validation d'un contrat)
- **Question posée** : contrat `specs/2026-12-09-sans-notifications.md`, présenté le 2026-12-09 après « Remove it
  entirely ».
- **Ce qui est retenu** : contrat validé (« Validate »), modifications de l'app comprises (retrait de l'onglet
  « Notifications » et de ses écrans ; onglet « Messages » dans la barre de « Mes offres »). Réponses :
  - rappel de la veille : étape de la conversation de la demande (« Conversation step ») ;
  - anciennes migrations : « truncate the old don't migrate it » — lu ainsi : les migrations déjà jouées perdent ce
    qui déplace ou écrit des notifications, rien n'est repris, la table est supprimée vide ; les modifier est accordé ;
  - barre de « Mes offres » : l'onglet cloche devient « Messages » (« Messages tab »).
- **Motif** : la table ne fait plus que doubler les étapes des conversations.
- **Portée** : web et app.
- **Tranché par** : l'humain
