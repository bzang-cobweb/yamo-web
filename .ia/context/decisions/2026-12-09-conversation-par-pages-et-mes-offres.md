Remplacée en partie par : 2026-12-09-sans-notifications-execution.md

# `2026-12-09` — Une conversation s'ouvre par pages ; « Mes offres » compte les conversations

Complète : 2026-12-08-contrat-conversations.md (critère « une page de messages par l'index »),
2026-12-08-conversations-lecture-et-bascule.md (« Mes offres » laissé de côté)

- **Type** : décision
- **Question posée** : la vérification finale du chantier (NO-GO) relève qu'ouvrir une conversation lit tous ses
  messages, et que la carte de « Mes offres » compte encore les alertes non lues des demandes. Options présentées le
  2026-12-09 : paginer (serveur et app), ne servir que les 50 derniers, ou amender le contrat ; compter les
  conversations ou garder les alertes. Réponses de l'humain : « Paginate (Recommended) » et « Conversations
  (Recommended) ».
- **Ce qui est retenu** :
  - **Par pages** : la page d'une conversation sert ses 50 derniers messages et étapes, lus par l'index
    (`conversation_id`, `created_at`, `id`), et `history_more` (`label`, `link`) s'il y en a d'autres ;
    `GET /api/v1/conversations/{uuid}/history?before={id}` sert les 50 précédents, passés par les mêmes écouteurs, et
    son propre `history_more`. **App** : remonter près du haut (à moins de 300 points, après que le lecteur a lui-même
    défilé) charge la page précédente et l'ajoute au-dessus sans déplacer le message lu (`maintainVisibleContentPosition`,
    chaque message étant un enfant direct du défilement), une roue en haut pendant le chargement ; plus de bouton (« i
    want automatic scroll », l'humain, le 2026-12-09, après l'essai au simulateur). `history_more.label` n'est plus lu par
    l'app.
  - **« Mes offres »** : le second compteur d'une carte compte les conversations non lues du lecteur sur l'offre (ses
    demandes et ses messages sur l'offre), une conversation pour une, en une sous-requête pour toute la liste ; il
    désigne « Messages » filtré sur l'offre (dans l'app, un compteur ne s'ouvre pas : seul le nombre compte).
- **Décidé seul** : le libellé reste « :count notification(s) non lue(s) », comme sur les cartes des demandes depuis
  l'étape 5 ; le point de la cloche dans la barre de « Mes offres » reste sur les alertes non lues de ses offres : il
  désigne l'onglet « Notifications » filtré, pas les conversations.
- **Motif** : le coût d'ouverture ne croît plus avec la longueur d'une conversation ; aucune carte de liste ne compte plus les fils
  dans `notifications`.
- **Portée** : web (module Conversation, liste des offres) ; app (écran d'une conversation).
- **Tranché par** : l'humain
