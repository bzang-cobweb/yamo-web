# `2026-12-02` — Les filtres des notifications de l'espace propriétaire

- **Type** : décision
- **Complète** : 2026-12-02-barre-mes-offres.md
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « quels sont les filtres a garder ou a ajouter dans
  notifications qui est dans l'espace propriétaire ? » ; recommandation (garder Type, Statut, Offre, Membre, Type de
  location, Non lues ; Type réduit aux demandes et messages ; Offre réduite à ses offres et toujours proposée ; rien à
  ajouter) ; réponse : « oui, fais-le ».
- **Ce qui est retenu** : avec le filtre caché `my_offers`, les filtres servis changent, côté serveur seulement :
  « Type » ne propose que Demande et Message, « Statut » que ceux des demandes, « Offre » ne propose que ses propres
  offres (celles que nomment ses notifications) et s'affiche sans condition, messages compris. Membre, Type de
  location et Non lues restent. L'onglet Notifications de l'app ne change pas.
  Mécanique : `NotificationFilter::scope()` (un module restreint la vue à ses types) et
  `NotificationFilter::fields($user, $filters)` ; `NotificationFilters::fields($user, $chosen)`.
- **Motif** : la demande.
- **Portée** : web (contrat `NotificationFilter`, `NotificationFilters`, `NotificationController`,
  `OfferNotificationFilter`, `PartnerNotificationFilter`, `NotificationFiltersTest`).
- **Tranché par** : l'humain (accord dans le chat)
