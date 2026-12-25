Remplacée (en partie) par : 2026-12-25-fil-de-reservation-toujours-ouvert.md

# `2026-12-08` — Contrat du chantier « Conversations séparées des notifications », validé

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « pourquoi lier le fil aux notifications qui vont
  souvent être supprimées après x temps ? quelle autre solution pour le fil », puis la structure, les performances,
  l'envoi, la création, le morph map, l'interface et le trait discutés, et « write the contract for the conversations
  chantier » ; contrat `specs/2026-12-08-conversations.md`.
- **Ce qui est retenu** : le contrat, et les réponses recommandées à ses cinq questions :
  1. plus d'« Écrire » dans une demande refusée, annulée, expirée ou terminée ;
  2. une conversation se garde tant que son sujet existe ;
  3. les notifications lues depuis 30 jours sont supprimées ;
  4. l'onglet « Notifications » garde une carte par conversation (option A), sans modification de l'app ;
  5. aucune dépendance ajoutée.
- **Motif** : un historique qui ne dépend plus du nettoyage des alertes ; des listes qui ne cherchent plus dans
  `notifications.data`.
- **Portée** : web (nouvelles tables, modules Offer, Partner, Subscription, Notification) ; l'app inchangée sauf accord.
- **Corollaires** : la reprise des fils existants se joue d'abord sur une copie, se vérifie par comptage et garde un
  retour arrière ; remplace à terme 2026-12-07-fil-demande-supprime-apres-cloture (fil supprimé avec ses alertes).
- **Tranché par** : l'humain (« Oui, valide »)
