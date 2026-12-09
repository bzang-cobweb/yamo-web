Remplacée en partie par : 2026-12-09-sans-notifications-execution.md

# `2026-12-08` — Conversations, étape 7 : nettoyage des alertes et recalcul des non lues

Remplace (en partie) : 2026-12-07-fil-demande-supprime-apres-cloture.md — `booking:prune-threads`, ses deux délais et
la page réduite ; 2026-11-19-contrat-centre-notifications.md — la seule règle des 90 jours

- **Type** : décision (exécution du contrat validé, questions 2 et 3)
- **Question posée** : « Start step 7 » (l'humain, dans le chat, le 2026-12-08), sur le contrat qui prévoit :
  conversations gardées tant que leur sujet existe ; alertes lues depuis 30 jours supprimées ; `conversations:recount`.
- **Ce qui est retenu** :
  - **`notification:prune`** (chaque jour) efface les alertes lues depuis plus de 30 jours
    (`NOTIFICATION_READ_RETENTION_DAYS`), et toujours celles de plus de 90 jours (`NOTIFICATION_RETENTION_DAYS`). Plus
    d'exception pour les fils de demandes (`notification.kept_thread_prefixes` retiré) : ce ne sont plus que des alertes.
  - **`booking:prune-threads` est supprimée** (commande, planification à 3 h, texte, test) : la conversation d'une
    demande close reste tant que la demande existe. Les réglages « Conservation du fil d'une demande close / terminée »
    quittent le back-office ; les colonnes `settings.closed_thread_days`, `settings.completed_thread_days` et
    `bookings.thread_pruned_at` sont retirées (migration avec retour arrière).
  - **`conversations:recount`** recalcule les non lues de chaque participant : messages et étapes d'un autre ou du
    système, qui lui étaient destinés, postérieurs à sa dernière lecture (tous s'il n'a jamais lu) ; `--dry-run` montre
    les compteurs faux sans les corriger. Pour connaître les destinataires, chaque ligne de `conversation_messages`
    garde `recipients` (vide : tous les autres participants ; migration additive).
- **Décidé seul** :
  - les colonnes et réglages devenus inutiles sont retirés plutôt que laissés morts (l'app n'est pas déployée) ;
  - une demande sans conversation (les séjours semés pour les avis) montre « Aucun message dans cette demande. » au
    lieu de « L'historique et la conversation de cette demande ne sont plus conservés. » ;
  - le recalcul compare les dates à la seconde : un message d'un autre écrit dans la même seconde que la dernière
    lecture compte comme lu.
- **Motif** : les messages et les étapes vivent désormais dans les conversations ; seules les alertes s'accumulent.
- **Corollaires** : le volume des conversations n'est plus borné par la clôture des demandes (motif de la décision du
  2026-12-07) ; à revoir si le volume pèse. Les messages écrits avant la colonne `recipients` se recomptent comme
  destinés à tous : MariaDB remis à zéro (notifications et conversations vidées, `booking:reset`, `partner:reset`),
  puis `conversations:recount --dry-run` : 97 participants, 0 compteur faux. Migrations vérifiées aller et retour.
- **Portée** : web (modules Notification, Conversation, Offer ; réglages). App : aucun changement.
- **Tranché par** : l'humain (contrat) ; Claude (exécution)
