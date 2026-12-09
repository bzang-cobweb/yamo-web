<?php

// Réservations et visites (décision 2026-11-19-contrat-reservations).

return [
    // Les coordonnées d'une demande, une fois acceptée (décision 2026-11-29-consentements).
    'contact_after_acceptance' => 'Visibles une fois la demande acceptée',
    'types' => ['stay' => 'Séjour', 'visit' => 'Visite'],
    'actions' => ['stay' => 'Réserver', 'visit' => 'Demander une visite', 'any' => 'Demander'],
    'statuses' => ['pending' => 'En attente', 'accepted' => 'Acceptée', 'refused' => 'Refusée', 'cancelled' => 'Annulée',
        // Enregistrées chaque nuit par booking:complete et booking:expire (décisions 2026-11-22-statut-termine-enregistre
        // et 2026-11-22-statut-expire-enregistre).
        'completed' => 'Terminée', 'expired' => 'Expirée'],
    // Les libellés des lignes d'une demande (décision 2026-11-20-lignes-demande).
    'lines' => [
        'whatsapp' => 'WhatsApp',
        'whatsapp_write' => 'Écrire',
        'review' => 'Votre avis',
        'member' => 'Membre',
        'contact' => 'Coordonnées',
        'phone' => 'Téléphone',
        'email' => 'E-mail',
        'address' => 'Adresse',
        'guests' => 'Personnes',
        'price' => 'Prix',
        'price_per' => 'Prix par :unit',
        'rent' => 'Loyer mensuel',
        'rent_net' => 'Loyer mensuel (sans charges)',
        'days' => 'Durée',
        'total' => 'Total',
        'total_without_charges' => 'Total (sans charges)',
        'charges' => 'Charges mensuelles',
        'deposit' => 'Caution',
        'deposit_months' => ':count mois de caution',
        'advance_months' => ':count mois d’avance',
    ],
    // Les dates d'une demande, libellé et valeur (décision 2026-11-20-heures-arrivee-depart).
    'dates' => [
        'arrival' => 'Arrivée',
        'departure' => 'Départ',
        'visit' => 'Visite',
        'from' => ':date à partir de :time',
        'until' => ':date au plus tard à :time',
    ],
    'period' => [
        'stay' => 'du :from au :to',
        'visit' => 'le :date',
        // Une visite avec une seconde date proposée.
    ],
    'own_offer' => 'Vous ne pouvez pas faire de demande sur votre propre offre.',
    // Le bouton d'une demande terminée, et de l'invitation à donner son avis (décision 2026-11-22-avis-apres-demande-terminee).
    // La sortie de booking:complete (décision 2026-11-22-statut-termine-enregistre).
    'completed_count' => ':count demande(s) passée(s) au statut « Terminée ».',
    // La sortie de booking:expire (décision 2026-11-22-statut-expire-enregistre).
    'expired_count' => ':count demande(s) passée(s) au statut « Expirée ».',
    // Inviter à donner son avis depuis la page d'une demande terminée (décision 2026-11-22-inviter-avis-depuis-la-demande).
    'invite_review' => [
        'button' => 'Inviter à donner un avis',
        'title' => 'Inviter à donner un avis',
        'submit' => 'Envoyer l\'invitation',
        'sent' => 'Invitation envoyée.',
        // Facultatif, joint à l'invitation (décision 2026-12-08-inviter-avis-message).
        'message' => 'Message',
        'not_possible' => 'Le membre ne peut pas être invité : la demande n\'est pas terminée ou il a déjà donné son avis.',
    ],
    'review_cta' => 'Laisser un avis',
    'expired' => 'Cette demande a expiré : sa date est passée.',
    'not_cancellable' => 'Cette demande ne peut plus être annulée.',
    // Décision 2026-12-02-annulation-48-heures.
    'cancel_too_late' => '{1} Une réservation acceptée ne peut plus être annulée à moins d’une heure de l’arrivée.|[2,*] Une réservation acceptée ne peut plus être annulée à moins de :count heures de l’arrivée.',
    'already_answered' => 'Cette demande a déjà une réponse.',
    'not_editable' => 'Cette demande a déjà une réponse : elle ne se modifie plus.',
    'unavailable' => "Ces dates ne sont pas disponibles : choisissez d'autres jours.",
    'accept_unavailable' => 'Ces dates sont déjà prises par un séjour accepté ou un jour bloqué : la demande ne peut pas être acceptée.',
    'overlap_refusal' => 'Ces dates sont déjà prises.',
    // Sous le titre de la page d'une notification de demande (décision 2026-12-08-notification-demande-sans-menu).
    'thread_type' => 'Demande',
    'form' => [
        'stay_title' => 'Réserver',
        'visit_title' => 'Demander une visite',
        // Une meublée : séjour ou visite au choix (décision 2026-12-06-contrat-vente).
        'any_title' => 'Demander',
        'type' => 'Je demande',
        'types' => ['stay' => 'Un séjour', 'visit' => 'Une visite'],
        'sent_any' => 'Demande envoyée. Le propriétaire vous répondra ; retrouvez-la dans « Mes réservations ».',
        'submit_any' => 'Envoyer la demande',
        'check_in' => "Date d'arrivée",
        'check_out' => 'Date de départ',
        'visit_date' => 'Date souhaitée',
        'guests' => 'Voyageurs',
        'message' => 'Message',
        'message_placeholder' => 'Présentez-vous, précisez vos besoins…',
        'price_help' => ':price ; le total figure dans le détail de la réservation une fois la demande envoyée.',
        'submit_stay' => 'Envoyer la demande',
        'submit_visit' => 'Envoyer la demande',
        'sent_stay' => 'Demande de séjour envoyée. Retrouvez-la, avec son total, dans « Mes réservations ».',
        'sent_visit' => 'Demande de visite envoyée. Le propriétaire vous répondra.',
        'pending_exists' => 'Vous avez déjà une demande en attente pour cette offre.',
        'own_overlap' => 'Vous avez déjà une demande pour cette offre sur ces dates.',
        'edit_title' => 'Modifier la :request',
        'save' => 'Enregistrer',
        'updated' => ':Request modifiée.',
        'edit' => 'Modifier',
        'too_far' => 'Choisissez une date dans les :days prochains jours.',
    ],
    'answer' => [
        'title' => 'Répondre à la demande',
        'guest' => 'Demandée par',
        'dates' => 'Dates',
        'answer' => 'Votre réponse',
        'accept' => 'Accepter',
        'refuse' => 'Refuser',
        'refusal_message' => 'Message',
        // Le message d'une acceptation (décision 2026-11-22-accepter-avec-message).
        'acceptance_message' => 'Message',
        'accept_other_visits' => '{1} Accepter aussi l\'autre visite de ce jour|[2,*] Accepter aussi les :count autres visites de ce jour',
        'accept_other_visits_short' => 'Accepter aussi les autres visites de ce jour',
        'submit' => 'Envoyer la réponse',
        'accepted' => ':Request acceptée.',
        'refused' => ':Request refusée.',
        'sent' => 'Réponse envoyée.',
    ],
    'cancel' => [
        'label' => 'Annuler la :request',
        'confirm' => 'Annuler cette demande ? Le propriétaire sera prévenu.',
        'done' => ':Request annulée.',
        // Depuis la page de la demande (décision 2026-11-21-annuler-depuis-le-detail).
        'button' => 'Annuler',
        'submit' => 'Confirmer',
        'message' => 'Message',
        'message_placeholder' => 'Expliquez pourquoi vous annulez…',
    ],
    'list' => [
        // Le nombre de la liste, sous les filtres (décision 2026-11-22-listes-nombre-en-tete).
        'count' => '{0} Aucune réservation|{1} :count réservation|[2,*] :count réservations',
        'mine' => 'Mes réservations',
        'mine_empty' => "Aucune demande pour l'instant.",
        'received' => 'Réservations reçues',
        'received_empty' => 'Aucune demande reçue pour l\'instant.',
        'guests' => ':count voyageur(s)',
        'guests_count' => '{1} :count voyageur|[2,*] :count voyageurs',
        'when_today' => 'Aujourd’hui',
        'when_tomorrow' => 'Demain',
        'when_in' => '[2,*] Dans :count jours',
        'when_ongoing' => 'En cours',
    ],
    // Le suivi d'une demande (décision 2026-11-20-suivi-demande).
    'history' => [
        'received' => ':Request envoyée',
        'accepted' => ':Request acceptée',
        'refused' => ':Request refusée',
        'cancelled' => ':Request annulée',
        'updated' => ':Request modifiée',
    ],
    // Le titre de la page d'une demande (décision 2026-11-22-detail-titre-sejour-visite).
    'detail_title' => ['stay' => 'Demande de séjour', 'visit' => 'Demande de visite'],
    // Une demande terminée, sur sa carte de « Messages » (décision 2026-12-09-carte-demande-statut).
    'card_completed' => ['stay' => 'Séjour terminé', 'visit' => 'Visite terminée'],
    'card_expired' => ['stay' => 'Demande de séjour expirée', 'visit' => 'Demande de visite expirée'],
    // Le titre de la barre du haut de la page d'une demande (décision 2026-11-22-detail-titre-compose-et-dates).
    'detail' => ['mine' => 'Ma réservation', 'received' => ':Request reçue', 'lines_title' => 'Détail :request'],
    // Les messages dans le fil d'une demande (décision 2026-12-04-messages-demande).
    'message' => [
        'write' => 'Écrire',
        'field' => 'Votre message',
        'placeholder' => 'Votre message…',
        'submit' => 'Envoyer',
        'sent' => 'Message envoyé.',
        'subject' => 'Message au sujet de « :title »',
    ],
    'notify' => [
        // Le type « Réservation » du filtre des notifications (décision 2026-11-24-notifications-types-reservation-partenaire).
        'filter_type' => 'Réservation',
        // Le type d'une notification de demande, par action, sur sa carte et dans le filtre « Type » (décisions
        // 2026-11-22-notification-par-action et 2026-11-22-types-sans-logement) ; `received_own` : sa propre demande.
        // Le type de demande dans chaque titre : « Demande de séjour acceptée » (décision 2026-11-26-titres-type-de-demande).
        'types' => [
            'received' => ':Request reçue',
            'received_own' => ':Request envoyée',
            'updated' => ':Request modifiée',
            'accepted' => ':Request acceptée',
            'refused' => ':Request refusée',
            'cancelled' => ':Request annulée',
        ],
        'filter_rental_type' => 'Transaction',
        // Le nombre de personnes d'une demande, dans le texte de la carte.
        'days' => '{1} :count jour|[2,*] :count jours',
        'people' => '{1} :count personne|[2,*] :count personnes',
        'title' => 'Demande',
        'greeting' => 'Bonjour :name,',
        'salutation' => "L'équipe :app",
        'requested' => [
            'subject' => ':Request reçue : :offer',
            'body' => ':guest a envoyé une :request pour « :offer » (:period).',
            // Sa propre demande, dans le fil du membre (décision 2026-11-21-reservation-comme-notification).
            'own' => 'Vous avez envoyé une :request pour « :offer » (:period).',
            // Le texte de la carte (décision 2026-11-22-textes-visite-sejour) ; un séjour, avec les personnes.
            'summary' => 'Une :request pour « :offer » (:period) a été enregistrée.',
            'summary_stay' => 'Une :request pour « :offer » (:period, :people) a été enregistrée.',
            'sms' => ':app : :guest a envoyé une :request pour « :offer » (:period). Répondez dans l\'app.',
        ],
        'accepted' => [
            'subject' => ':Request acceptée : :offer',
            'body' => 'Votre :request pour « :offer » (:period) a été acceptée.',
            // Sa propre réponse, dans le fil du propriétaire (décision 2026-11-20-reponse-dans-son-fil).
            'own' => 'Vous avez accepté la :request de :guest pour « :offer » (:period).',
            // Le texte de la carte, sans le nom de qui agit (décision 2026-11-22-reponse-visite-sejour).
            'summary' => 'Votre :request pour « :offer » (:period) a été acceptée.',
            'summary_stay' => 'Votre :request pour « :offer » (:period, :people) a été acceptée.',
            'sms' => ':app : votre :request pour « :offer » (:period) a été acceptée.',
        ],
        'refused' => [
            'subject' => ':Request refusée : :offer',
            'body' => 'Votre :request pour « :offer » (:period) a été refusée.',
            // Sa propre réponse, dans le fil du propriétaire (décision 2026-11-20-reponse-dans-son-fil).
            'own' => 'Vous avez refusé la :request de :guest pour « :offer » (:period).',
            // Le texte de la carte, sans le nom de qui agit (décision 2026-11-22-reponse-visite-sejour).
            'summary' => 'Votre :request pour « :offer » (:period) a été refusée.',
            'summary_stay' => 'Votre :request pour « :offer » (:period, :people) a été refusée.',
            'sms' => ':app : votre :request pour « :offer » (:period) a été refusée.',
        ],
        'cancelled' => [
            'subject' => ':Request annulée : :offer',
            'body' => ':guest a annulé sa :request pour « :offer » (:period).',
            'own' => 'Vous avez annulé votre :request pour « :offer » (:period).',
            // Le texte de la carte, sans le nom de qui agit (décision 2026-11-22-annulation-visite-sejour).
            'summary' => 'La :request pour « :offer » (:period) a été annulée.',
            'summary_stay' => 'La :request pour « :offer » (:period, :people) a été annulée.',
            'sms' => ':app : :guest a annulé sa :request pour « :offer » (:period).',
        ],
        // La demande modifiée par le membre (décision 2026-11-21-demande-modifiee-notification).
        'updated' => [
            'subject' => ':Request modifiée : :offer',
            'body' => ':guest a modifié sa :request pour « :offer » (:period).',
            'own' => 'Vous avez modifié votre :request pour « :offer » (:period).',
            'summary' => 'La :request pour « :offer » a été modifiée (:period).',
            'summary_stay' => 'La :request pour « :offer » a été modifiée (:period, :people).',
            'sms' => ':app : :guest a modifié sa :request pour « :offer » (:period). Répondez dans l\'app.',
        ],
        'message' => 'Message : :message',
        'open_app' => 'Retrouvez vos demandes dans l\'app, rubrique « :section ».',
        'type_lower' => ['stay' => 'un séjour', 'visit' => 'une visite'],
        // L'invitation à donner son avis, le lendemain de la fin (décision 2026-11-22-invitation-avis).
        // Le rappel de la veille (décision 2026-12-02-rappel-la-veille).
        'reminder' => [
            'title' => 'C’est demain',
            'subject' => 'Rappel : « :offer » demain',
            'body' => 'Votre séjour à « :offer » commence demain (:period).',
            'body_visit' => 'Votre visite de « :offer » a lieu demain (:period).',
            'body_host' => ':guest arrive demain à « :offer » (:period).',
            'body_host_visit' => ':guest visite « :offer » demain (:period).',
            'sms' => ':app : votre séjour à « :offer » commence demain.',
            'sms_visit' => ':app : votre visite de « :offer » a lieu demain.',
            'sms_host' => ':app : :guest arrive demain à « :offer ».',
            'sms_host_visit' => ':app : :guest visite « :offer » demain.',
            'sent' => ':count rappel(s) de la veille envoyé(s).',
        ],
        'review' => [
            'title' => 'Votre avis',
            'subject' => 'Votre avis sur « :offer »',
            'body' => 'Votre séjour :period à « :offer ».',
            'body_visit' => 'Votre visite de « :offer » (:period) est terminée. Laissez un avis.',
            'sms' => ':app : votre séjour à « :offer » est terminé. Laissez un avis dans l\'app.',
            'sms_visit' => ':app : votre visite de « :offer » est terminée. Laissez un avis dans l\'app.',
            'open_app' => 'Ouvrez l\'app pour donner votre avis sur l\'offre.',
            'sent' => ':count invitation(s) à donner son avis envoyée(s).',
        ],
        // « demande de séjour », « demande de visite » : les textes d'une annulation (décision 2026-11-22-annulation-visite-sejour).
        // Le titre d'une carte de demande (décision 2026-12-04-carte-type-abonnement).
        'card_title' => ['stay' => 'Demande de séjour', 'visit' => 'Demande de visite', 'any' => 'Demande'],
        'request_lower' => ['stay' => 'demande de séjour', 'visit' => 'demande de visite', 'any' => 'demande'],
    ],
    'resource' => [
        'singular' => 'Réservation',
        'plural' => 'Réservations',
        'offer' => 'Offre',
        'guest' => 'Membre',
        'type' => 'Type',
        'check_in' => 'Arrivée',
        'check_out' => 'Départ',
        'guests' => 'Voyageurs',
        'show_address' => 'Adresse affichée au voyageur',
        'message' => 'Message',
        'total' => 'Total',
        'status' => 'Statut',
        'acceptance_message' => 'Message d\'acceptation',
        'refusal_message' => 'Message de refus',
        'answered_at' => 'Réponse le',
        'cancelled_at' => 'Annulée le',
        'created_at' => 'Demandée le',
    ],
    // Profil : réservations, logements, demandes par logement (décision 2026-11-19-contrat-reservations-logements-profil).
    'profile' => [
        'filter_status' => 'Statut',
        // L'ancien « Statut » de « Mes réservations », renommé (décision 2026-11-21-reservations-filtre-statut).
        'filter_booking_type' => 'Séjour ou visite',
        'filter_period' => 'Période',
        // D'après les dates seulement (décision 2026-11-21-reservations-periode-dates).
        'period_upcoming' => 'À venir',
        'period_ongoing' => 'En cours',
        'period_past' => 'Passées',
        'filter_any' => 'Tous',
        'filter_upcoming' => 'À venir',
        'filter_pending' => 'En attente',
        'filter_past' => 'Passée',
        'filter_city' => 'Ville',
        'filter_offer' => 'Offre',
        'requests_all' => 'Demandes',
        // Le lien de « Mon espace », sous « Hôte » (décision 2026-12-08-mon-espace-demandes-recues).
        'received_link' => 'Demandes reçues',
        'requests_count' => '{0} Aucune demande reçue|{1} :count demande reçue|[2,*] :count demandes reçues',
        'pending_count' => '{1} :count réservation en attente|[2,*] :count réservations en attente',
        'unread_count' => '{1} :count notification non lue|[2,*] :count notifications non lues',
        'show_address' => 'Afficher l\'adresse',
        'hide_address' => 'Masquer l\'adresse',
        'address_shown' => 'Adresse affichée au voyageur.',
        'address_hidden' => 'Adresse masquée au voyageur.',
        'accept' => 'Accepter',
        // Le nombre des autres demandes, sans leurs noms (décision 2026-11-22-accepter-nombre-chevauchements).
        // La note de la liste des demandes en conflit ; son libellé, `accept_conflicts` (décision 2026-12-08-conflits-en-cases).
        'accept_overlaps' => 'Les demandes sélectionnées seront refusées.',
        'accept_conflicts' => '{1} :count demande de séjour en conflit sur ces dates|[2,*] :count demandes de séjour en conflit sur ces dates',
        // L'aide de la liste des autres visites du jour (décision 2026-12-08-visites-a-cocher).
        'accept_visits_help' => 'Les demandes sélectionnées seront aussi acceptées.',
        // La note de la liste des autres visites du jour (décision 2026-12-08-visites-meme-jour-note).
        'accept_visits' => '{1} :count autre demande de visite le même jour|[2,*] :count autres demandes de visite le même jour',
        // Les autres visites du même jour (décision 2026-11-22-accepter-autres-visites).
        'accept_same_day_visits' => '{1} :count autre visite est demandée ce jour-là.|[2,*] :count autres visites sont demandées ce jour-là.',
        'accepted_notice' => ':Request acceptée.',
        'refuse' => 'Refuser',
        'accept_title' => 'Accepter la demande',
        'accept_submit' => 'Accepter la demande',
        'refuse_title' => 'Refuser la demande',
        'refuse_submit' => 'Refuser la demande',
        'offer_status' => 'Statut',
        'filter_booking_status' => 'Réservation',
    ],
    // Le calendrier d'une offre (décision 2026-11-19-contrat-calendrier-offre).
    'calendar' => [
        'title' => 'Calendrier',
        'button' => 'Calendrier',
        // Le jour dans « Bloquer » et sa confirmation (décision 2026-12-02-calendrier-sans-erreur).
        'day_format' => 'dddd D MMMM',
        'block' => 'Rendre indisponible le :date',
        'block_confirm' => 'Rendre indisponible le :date ? Plus personne ne pourra le demander.',
        'block_confirm_refuse' => '{1} Rendre indisponible le :date ? La demande en attente ce jour-là sera refusée, et son auteur prévenu.|[2,*] Rendre indisponible le :date ? Les :count demandes en attente ce jour-là seront refusées, et leurs auteurs prévenus.',
        'blocked' => 'Jour rendu indisponible.',
        'unblock' => 'Rendre disponible le :date',
        'unblocked' => 'Jour de nouveau disponible.',
        'block_accepted' => 'Un séjour accepté occupe ce jour : il ne peut pas être rendu indisponible.',
        'block_past' => 'Ce jour est passé.',
        'empty_day' => 'Aucune demande ce jour-là.',
        'offer_tags' => [
            'pending' => '{1} :count en attente|[2,*] :count en attente',
            'accepted' => '{1} :count acceptée|[2,*] :count acceptées',
        ],
        // Les mêmes mots que les statuts des demandes (décision 2026-12-02-legende-statuts).
        'legend' => [
            'accepted' => 'Acceptée',
            'pending' => 'En attente',
            'conflict' => 'En conflit',
            'blocked' => 'Indisponible',
        ],
    ],
    // Les étapes d'une conversation qui ne sont pas un statut (décision 2026-12-09-contrat-sans-notifications).
    'conversation_step' => [
        'reminder' => 'C’est demain',
        'review_invited' => 'Avis du membre demandé',
        'guest_review_invited' => 'Note du membre demandée',
        'review_given' => 'Avis du membre donné',
        'review_updated' => 'Avis du membre modifié',
        'guest_review_given' => 'Note du membre donnée',
        'guest_review_updated' => 'Note du membre modifiée',
    ],
    // Une demande sans conversation, sur sa page (décision 2026-12-08-conversations-nettoyage).
    'summary' => [
        'subtitle' => 'Aucun message dans cette demande.',
    ],
    // La page d'une demande (décision 2026-12-07-page-demande).
    'space' => [
        'discussion' => 'Discussion',
        'dates' => 'Dates',
        'price' => 'Prix',
        'host' => 'Hôte',
        'view_offer' => 'Voir l\'offre',
        'open' => 'Voir la demande',
        // L'avis de l'autre partie sur la page d'une demande (décision 2026-12-08-avis-de-l-autre-partie).
        'member_review' => 'Avis du membre',
        'host_review' => 'Avis du propriétaire',
        // Celui de l'autre, à l'aveugle (décision 2026-12-08-avis-a-l-aveugle).
        'review_hidden' => "Déjà donné : il s'affichera quand vous aurez donné le vôtre.",
    ],
];
