Remplacée en partie par : 2026-12-08-conversations-nettoyage.md

# `2026-12-07` — Le fil d'une demande est supprimé en entier après sa clôture, son délai passé ; une page réduite le remplace

Remplace (en partie) : 2026-11-19-contrat-centre-notifications (la suppression au bout de 90 jours, pour le fil d'une
demande)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 :
  - « une notification est automatiquement supprimée après x temps ? » ;
  - « donc pour une demande on perdra tout le fil ? » ;
  - « si on a beaucoup d'utilisateur ça peut énormément peser… » ;
  - « et si on le faisait une fois qu'une réservation est expirée, refusée, annulée ou terminée ? ». Proposition : à la
    clôture, avec un délai. Réponse : « Oui, applique-les ».
- **Ce qui est retenu** :
  - **`booking:prune-threads`** (chaque nuit à 3 h) supprime **en entier** le fil d'une demande close, étapes et
    messages, une fois son délai passé :
    - refusée, annulée ou expirée : `closed_thread_days` jours après la réponse, l'annulation ou la date passée
      (30 par défaut) ;
    - terminée : `completed_thread_days` jours après son dernier jour (90 par défaut).

    Une demande en attente, acceptée, à venir ou en cours n'est jamais touchée. La demande elle-même reste en base.
    `bookings.thread_pruned_at` évite de la traiter deux fois.
  - **Les deux délais** se règlent dans « Application » au back-office (`settings.closed_thread_days`,
    `completed_thread_days`).
  - **`notification:prune`** (90 jours, `NOTIFICATION_RETENTION_DAYS`) ne touche plus les fils de demandes : les
    modules déclarent ces préfixes dans `notification.kept_thread_prefixes`, et Offer y ajoute `booking:`.
  - **La page réduite d'une demande** (`offer.booking.summary`, à lire seulement, sans bouton) : logement, membre
    (pour le propriétaire), dates, personnes, total, statut, et la phrase « L'historique et la conversation de cette
    demande ne sont plus conservés. ».
    - Quand une demande n'a plus de notification, sa carte de « Mes réservations », de « Réservations reçues » et du
      calendrier ouvre cette page, au lieu de la fiche du logement.
    - Seuls le membre et le propriétaire l'ouvrent (404 sinon).
- **Motif** : borner le volume des notifications et des messages, sans amputer le fil d'une demande en cours.
- **Décidé seul** :
  - **Date de clôture** :
    - refusée : la date de réponse ;
    - annulée : la date d'annulation (à défaut, sa dernière modification) ;
    - expirée : sa date passée.
  - **Défaut corrigé au passage** : l'invitation du propriétaire à noter le membre ne porte plus `booking_id`, sinon
    la carte de la demande s'ouvrait sur l'invitation plutôt que sur son fil.
- **Portée** :
  - Web : migrations (`settings`, `bookings`), `Setting`, `SettingResource`, `PruneBookingThreadsCommand`,
    `PruneNotificationsCommand`, configuration Notification, `OfferServiceProvider`, `Booking`,
    `BookingSummaryForm`, listes des demandes, `MemberRatingInvitation`, textes fr/en/de, tests.
  - Rien dans l'app : la page réduite est un formulaire servi.
- **Tranché par** : l'humain (règles) ; session (détails ci-dessus)
