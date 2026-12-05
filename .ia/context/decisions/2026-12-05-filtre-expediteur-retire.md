# `2026-12-05` — Plus de filtre « Expéditeur » dans les notifications

Remplace : 2026-11-26-filtre-expediteur.md ; 2026-11-20-filtres-notifications.md (en partie : le filtre « Membre »)

- **Type** : décision
- **Question posée** : « enlever le filtres expediteur dans tous les filtres ».
- **Ce qui est retenu** : le filtre `user` (« Expéditeur ») n'est plus servi dans les filtres des notifications, partout où cette liste s'ouvre (notifications, celles d'une offre, d'un partenaire, « mes offres ») : `NotificationFilters` ne le décrit plus, ne l'applique plus et ne cherche plus les membres ; la clé `notification::notification.filter_user` est retirée (fr, en, de). Un `filter[user]` envoyé par une ancienne app est ignoré. La recherche par le nom de qui agit reste.
- **Motif** : demande de l'humain ; un seul domicile, `NotificationFilters`, sert tous ces filtres.
- **Portée** : les filtres des listes de notifications ; aucune version de l'app (les filtres sont servis).
- **Corollaires** : `NotificationFiltersTest` vérifie l'absence du filtre et qu'un `filter[user]` ne restreint plus rien ; `BookingThreadTest` ne lit plus ses options.
- **Tranché par** : humain, 2026-12-05
