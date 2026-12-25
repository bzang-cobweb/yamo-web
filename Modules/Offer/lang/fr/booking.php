<?php

// Réservations et visites (décision 2026-11-19-contrat-reservations).

return [
    // Les coordonnées d'une demande, une fois acceptée (décision 2026-11-29-consentements).
    'contact_after_acceptance' => 'Visibles une fois la réservation acceptée',
    'types' => ['stay' => 'Séjour', 'visit' => 'Visite'],
    'actions' => ['stay' => 'Réserver', 'visit' => 'Réserver une visite', 'any' => 'Réserver'],
    'statuses' => ['pending' => 'En attente', 'accepted' => 'Acceptée', 'refused' => 'Refusée', 'cancelled' => 'Annulée',
        // Enregistrées chaque nuit par booking:complete et booking:expire (décisions 2026-11-22-statut-termine-enregistre
        // et 2026-11-22-statut-expire-enregistre).
        'completed' => 'Terminée', 'expired' => 'Expirée'],
    // Les libellés des lignes d'une demande (décision 2026-11-20-lignes-demande).
    'lines' => [
        'whatsapp' => 'WhatsApp',
        'whatsapp_write' => 'Écrire',
        'review' => 'Votre avis',
        'member' => 'Client',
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
        'discount' => 'Réduction',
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
    'own_offer' => 'Vous ne pouvez pas faire de réservation sur votre propre annonce.',
    // Le bouton d'une demande terminée, et de l'invitation à donner son avis (décision 2026-11-22-avis-apres-demande-terminee).
    // La sortie de booking:complete (décision 2026-11-22-statut-termine-enregistre).
    'completed_count' => ':count réservation(s) passée(s) au statut « Terminée ».',
    // La sortie de booking:expire (décision 2026-11-22-statut-expire-enregistre).
    'expired_count' => ':count réservation(s) passée(s) au statut « Expirée ».',
    // Inviter à donner son avis depuis la page d'une demande terminée (décision 2026-11-22-inviter-avis-depuis-la-demande).
    'invite_review' => [
        'button' => 'Inviter à donner un avis',
        'title' => 'Inviter à donner un avis',
        'submit' => 'Envoyer l\'invitation',
        'sent' => 'Invitation envoyée.',
        // Facultatif, joint à l'invitation (décision 2026-12-08-inviter-avis-message).
        'message' => 'Message',
        'not_possible' => 'Le client ne peut pas être invité : la réservation n\'est pas terminée ou il a déjà donné son avis.',
    ],
    'review_cta' => 'Laisser un avis',
    'expired' => 'Cette réservation a expiré : sa date est passée.',
    'not_cancellable' => 'Cette réservation ne peut plus être annulée.',
    // Tardive, ou par l'annonceur : son étape dans le fil et sa page (contrat 2026-12-25-annulation-tardive).
    'cancellation' => ['label' => 'Annulation', 'late' => 'Annulation tardive', 'host' => 'Annulée par l\'annonceur', 'host_late' => 'Annulation tardive par l\'annonceur'],
    // Qui a annulé, au back-office (`BookingCancellationEnum`).
    'cancellation_reasons' => [
        'guest' => 'Par le client',
        'host' => 'Par l\'annonceur',
        'account_closed' => 'Par :app : compte fermé',
        'account_deleted' => 'Compte supprimé par le membre',
        'account_suspended' => 'Par :app : compte suspendu',
        'offer_deactivated' => 'Par :app : annonce désactivée',
    ],
    'already_answered' => 'Cette réservation a déjà une réponse.',
    'not_editable' => 'Cette réservation a déjà une réponse : elle ne se modifie plus.',
    'unavailable' => "Ces dates ne sont pas disponibles : choisissez d'autres jours.",
    'accept_unavailable' => 'Ces dates sont déjà prises par un séjour accepté ou un jour bloqué : la réservation ne peut pas être acceptée.',
    'overlap_refusal' => 'Ces dates sont déjà prises.',
    'offer_unavailable' => 'L\'annonce n\'est plus disponible.',
    // Sous le titre de la page d'une notification de demande (décision 2026-12-08-notification-demande-sans-menu).
    'thread_type' => 'Réservation',
    'form' => [
        // Le titre du panneau « Modifier » (décision 2026-12-10-modifier-reservation-titre).
        'edit_panel' => ['stay' => 'Modifier le séjour', 'visit' => 'Modifier la visite'],
        // La règle d'annulation, en note (décision 2026-12-10-reservation-regle-annulation).
        'cancel_rule_eve' => 'Vous pourrez l\'annuler jusqu\'à la veille de :start.',
        // À moins du délai du back-office (contrat 2026-12-25-annulation-tardive).
        'cancel_rule_late' => '{1} À moins d\'une heure, l\'annulation sera signalée comme tardive.|[2,*] À moins de :count heures, l\'annulation sera signalée comme tardive.',
        'cancel_rule_late_days' => '{1} À moins d\'un jour, l\'annulation sera signalée comme tardive.|[2,*] À moins de :count jours, l\'annulation sera signalée comme tardive.',
        'cancel_rule_start' => ['stay' => "l'arrivée", 'visit' => 'la visite', 'any' => "l'arrivée ou la visite"],
        'stay_title' => 'Réserver',
        'visit_title' => 'Réserver une visite',
        // Une meublée : séjour ou visite au choix (décision 2026-12-06-contrat-vente).
        'any_title' => 'Réserver',
        'type' => 'Je réserve',
        'types' => ['stay' => 'Un séjour', 'visit' => 'Une visite'],
        'sent_any' => 'Réservation envoyée. L\'annonceur vous répondra ; retrouvez-la dans « Mes réservations ».',
        'submit_any' => 'Envoyer la réservation',
        'check_in' => "Date d'arrivée",
        'check_out' => 'Date de départ',
        'visit_date' => 'Date souhaitée',
        'guests' => 'Voyageurs',
        'message' => 'Message',
        'message_placeholder' => 'Présentez-vous, précisez vos besoins…',
        'price_help' => ':price ; le total figure dans le détail de la réservation une fois envoyée.',
        // Le prix avant l'envoi (décision 2026-12-10-prix-des-reserver).
        'price_help_deposit' => ':price · Caution : :deposit. Total : prix × durée + caution, dans le détail une fois envoyée.',
        'move_in_help' => 'Loyer : :rent · à l’entrée : :parts, soit :total.',
        'and' => ' et ',
        'without_charges' => ' (sans charges)',
        'submit_stay' => 'Envoyer la réservation',
        'submit_visit' => 'Envoyer la réservation',
        'sent_stay' => 'Réservation de séjour envoyée. Retrouvez-la, avec son total, dans « Mes réservations ».',
        'sent_visit' => 'Réservation de visite envoyée. L\'annonceur vous répondra.',
        'pending_exists' => 'Vous avez déjà une réservation en attente pour cette annonce.',
        'own_overlap' => 'Vous avez déjà une réservation pour cette annonce sur ces dates.',
        'edit_title' => 'Modifier la :request',
        'save' => 'Enregistrer',
        'updated' => ':Request modifiée.',
        'edit' => 'Modifier',
        'too_far' => 'Choisissez une date dans les :days prochains jours.',
        // Réductions (décision 2026-12-11-reductions-semaine-mois).
        'discount' => 'Réduction : :list.',
        'discount_from' => ':percent % dès :days jours',
        // Durée minimum et délai de prévenance (décision 2026-12-11-duree-minimum-et-prevenance).
        'min_days' => 'Séjour de :days jours au moins.',
        'notice_days' => '{1} Réservez au moins 1 jour à l\'avance.|[2,*] Réservez au moins :days jours à l\'avance.',
    ],
    'answer' => [
        'title' => 'Répondre à la réservation',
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
        // Le titre du panneau (décision 2026-12-10-annuler-visite-titre).
        'panel' => ['stay' => 'Annuler le séjour', 'visit' => 'Annuler la visite'],
        'label' => 'Annuler la :request',
        'confirm' => 'Annuler cette réservation ? L\'annonceur sera prévenu.',
        'done' => ':Request annulée.',
        // Depuis la page de la demande (décision 2026-11-21-annuler-depuis-le-detail).
        'button' => 'Annuler',
        'message' => 'Message',
        'message_placeholder' => 'Expliquez pourquoi vous annulez…',
        // Ce que lit l'annonceur avant d'annuler, puis, tardive, ce que verra l'autre (contrat 2026-12-25-annulation-tardive).
        'host_note' => 'Une annulation est définitive. Les dates seront de nouveau libres : bloquez-les dans le calendrier si le logement n\'est pas disponible.',
        'late' => '{1} :Start est dans moins d\'une heure :|[2,*] :Start est dans moins de :count heures :',
        'late_days' => '{1} :Start est dans moins d\'un jour :|[2,*] :Start est dans moins de :count jours :',
        'late_guest' => 'l\'annonceur verra que l\'annulation est tardive.',
        'late_host' => 'le client verra que l\'annulation est tardive.',
    ],
    'list' => [
        // Sous « Filtres », la liste et sa période (décision 2026-12-18-filtres-sous-titre-periode).
        'filters_period' => [
            'mine' => ['today' => 'Mes réservations d\'aujourd\'hui', 'upcoming' => 'Mes réservations à venir', 'past' => 'Mes réservations passées'],
            'received' => ['today' => 'Réservations reçues d\'aujourd\'hui', 'upcoming' => 'Réservations reçues à venir', 'past' => 'Réservations reçues passées'],
        ],
        // Le nombre de la liste, sous les filtres (décision 2026-11-22-listes-nombre-en-tete).
        'count' => '{0} Aucune réservation|{1} :count réservation|[2,*] :count réservations',
        'mine' => 'Mes réservations',
        'mine_empty' => "Aucune réservation pour l'instant.",
        'received' => 'Réservations reçues',
        'received_empty' => 'Aucune réservation reçue pour l\'instant.',
        'guests' => ':count voyageur(s)',
        'guests_count' => '{1} :count voyageur|[2,*] :count voyageurs',
        // L'échéance d'une réservation acceptée, en pastille (décision 2026-12-12-pastille-echeance-hote-voyageur).
        'when' => [
            'arrival_today' => 'Arrivée aujourd’hui',
            'arrival_tomorrow' => 'Arrivée demain',
            'arrival_in' => '[2,*] Arrivée dans :count jours',
            'departure_today' => 'Départ aujourd’hui',
            'ongoing' => 'En cours',
            'visit_today' => 'Visite aujourd’hui',
            'visit_tomorrow' => 'Visite demain',
            'visit_in' => '[2,*] Visite dans :count jours',
        ],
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
    'detail_title' => ['stay' => 'Réservation de séjour', 'visit' => 'Réservation de visite'],
    // Une demande terminée, sur sa carte de « Messages » (décision 2026-12-09-carte-demande-statut).
    'card_completed' => ['stay' => 'Séjour terminé', 'visit' => 'Visite terminée'],
    'card_expired' => ['stay' => 'Réservation de séjour expirée', 'visit' => 'Réservation de visite expirée'],
    // Le titre de la barre du haut de la page d'une demande (décision 2026-11-22-detail-titre-compose-et-dates).
    'detail' => ['mine' => 'Ma réservation', 'menu_owner' => 'Réservation', 'received' => ':Request reçue', 'lines_title' => 'Détail :request'],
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
        // Le rappel à l'hôte d'une réservation sans réponse (décision 2026-12-10-delai-de-reponse).
        // Une demande expirée sans réponse, au membre et à l'hôte (décision 2026-12-12-avertir-expiration).
        'expired' => [
            'subject' => 'Votre :request pour « :offer » a expiré',
            'body' => 'L\'annonceur n\'a pas répondu à temps à votre :request pour « :offer » (:period) : elle a expiré. Vous pouvez en faire une autre.',
            'sms' => ':app : votre :request pour « :offer » a expiré, l\'annonceur n\'a pas répondu à temps.',
            'subject_host' => 'La :request de :guest a expiré',
            'body_host' => 'Vous n\'avez pas répondu à temps à la :request de :guest pour « :offer » (:period) : elle a expiré.',
            'sms_host' => ':app : la :request de :guest pour « :offer » a expiré sans votre réponse.',
            'button' => 'Voir la réservation',
        ],
        // À la fin d'un SMS de réservation, sa référence (décision 2026-12-12-reference-sms).
        'sms_reference' => 'Réf. :reference',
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
        'title' => 'Réservation',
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
            'body' => ':late:guest a annulé sa :request pour « :offer » (:period).',
            'own' => 'Vous avez annulé votre :request pour « :offer » (:period).',
            // Le texte de la carte, sans le nom de qui agit (décision 2026-11-22-annulation-visite-sejour).
            'summary' => 'La :request pour « :offer » (:period) a été annulée.',
            'summary_stay' => 'La :request pour « :offer » (:period, :people) a été annulée.',
            'sms' => ':app : :late:guest a annulé sa :request pour « :offer » (:period).',
        ],
        // Annulée par l'annonceur, au client (contrat 2026-12-25-annulation-tardive).
        'cancelled_by_host' => [
            'subject' => ':Request annulée : :offer',
            'body' => 'Ne versez rien. :late:host a annulé votre :request pour « :offer » (:period).',
            'own' => 'Vous avez annulé la :request de :guest pour « :offer » (:period).',
            'sms' => ':app : Ne versez rien. :late:host a annulé votre :request pour « :offer » (:period).',
        ],
        // En tête de l'objet, du texte et du SMS d'une annulation tardive.
        'late' => ['subject' => 'Annulation tardive ·', 'text' => 'Annulation tardive.'],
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
        'open_app' => 'Retrouvez vos réservations dans l\'app, rubrique « :section ».',
        'type_lower' => ['stay' => 'un séjour', 'visit' => 'une visite'],
        // L'invitation à donner son avis, le lendemain de la fin (décision 2026-11-22-invitation-avis).
        // Le rappel de la veille (décision 2026-12-02-rappel-la-veille).
        'answer_reminder' => [
            'subject' => 'La réservation de :guest attend votre réponse',
            'body' => 'La réservation de :guest pour « :offer » (:period) attend toujours votre réponse. Vous pouvez l\'accepter ou la refuser.',
            'button' => 'Répondre',
            'sms' => ':app : la réservation de :guest pour « :offer » attend toujours votre réponse dans l\'app.',
            'sent' => ':count rappel(s) de réponse envoyé(s).',
        ],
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
            // Au client, les instructions d'arrivée (décision 2026-12-11-rappel-instructions-arrivee).
            'arrival' => 'Instructions d’arrivée : :instructions',
            'sms_arrival' => 'Les instructions d’arrivée sont dans l’app.',
            'sent' => ':count rappel(s) de la veille envoyé(s).',
        ],
        'review' => [
            'title' => 'Votre avis',
            'subject' => 'Votre avis sur « :offer »',
            'body' => 'Votre séjour :period à « :offer ».',
            'body_visit' => 'Votre visite de « :offer » (:period) est terminée. Laissez un avis.',
            'sms' => ':app : votre séjour à « :offer » est terminé. Laissez un avis dans l\'app.',
            'sms_visit' => ':app : votre visite de « :offer » est terminée. Laissez un avis dans l\'app.',
            'open_app' => 'Ouvrez l\'app pour donner votre avis sur l\'annonce.',
            'sent' => ':count invitation(s) à donner son avis envoyée(s).',
        ],
        // « demande de séjour », « demande de visite » : les textes d'une annulation (décision 2026-11-22-annulation-visite-sejour).
        // Le titre d'une carte de demande (décision 2026-12-04-carte-type-abonnement).
        'card_title' => ['stay' => 'Réservation de séjour', 'visit' => 'Réservation de visite', 'any' => 'Réservation'],
        'request_lower' => ['stay' => 'réservation de séjour', 'visit' => 'réservation de visite', 'any' => 'réservation'],
    ],
    'resource' => [
        'singular' => 'Réservation',
        'plural' => 'Réservations',
        'offer' => 'Annonce',
        'guest' => 'Client',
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
        'cancellation' => 'Annulation',
        'cancel_message' => 'Motif de l\'annulation',
        'created_at' => 'Demandée le',
    ],
    // Profil : réservations, logements, demandes par logement (décision 2026-11-19-contrat-reservations-logements-profil).
    'profile' => [
        'filter_status' => 'Statut',
        // L'ancien « Statut » de « Mes réservations », renommé (décision 2026-11-21-reservations-filtre-statut).
        'filter_booking_type' => 'Séjour ou visite',
        'filter_period' => 'Période',
        // D'après les dates seulement (décision 2026-11-21-reservations-periode-dates).
        // Le titre de la liste selon la période (décision 2026-12-11-titres-par-periode).
        'period_count' => ['today' => '{0} Aucune réservation aujourd\'hui|{1} :count réservation aujourd\'hui|[2,*] :count réservations aujourd\'hui', 'upcoming' => '{0} Aucune réservation à venir|{1} :count réservation à venir|[2,*] :count réservations à venir', 'past' => '{0} Aucune réservation passée|{1} :count réservation passée|[2,*] :count réservations passées'],
        'period_today' => 'Aujourd\'hui',
        // Le résumé du jour de l'hôte (décision 2026-12-10-vue-aujourd-hui-hote).
        'today' => ['summary' => ':parts', 'arrivals' => '{1} :count arrivée|[2,*] :count arrivées', 'departures' => '{1} :count départ|[2,*] :count départs', 'ongoing' => '{1} :count en cours|[2,*] :count en cours', 'visits' => '{1} :count visite|[2,*] :count visites'],
        'period_upcoming' => 'À venir',
        'period_past' => 'Passées',
        'filter_any' => 'Tous',
        'filter_upcoming' => 'À venir',
        'filter_pending' => 'En attente',
        'filter_past' => 'Passée',
        'filter_city' => 'Ville',
        'filter_offer' => 'Annonce',
        'requests_all' => 'Réservations',
        // Le lien de « Mon espace », sous « Hôte » (décision 2026-12-08-mon-espace-demandes-recues).
        'received_link' => 'Réservations reçues',
        'requests_count' => '{0} Aucune réservation reçue|{1} :count réservation reçue|[2,*] :count réservations reçues',
        'pending_count' => '{1} :count réservation en attente|[2,*] :count réservations en attente',
        'unread_count' => '{1} :count message non lu|[2,*] :count messages non lus',
        'show_address' => 'Afficher l\'adresse',
        'hide_address' => 'Masquer l\'adresse',
        'address_shown' => 'Adresse affichée au voyageur.',
        'address_hidden' => 'Adresse masquée au voyageur.',
        'accept' => 'Accepter',
        // Le nombre des autres demandes, sans leurs noms (décision 2026-11-22-accepter-nombre-chevauchements).
        // La note de la liste des demandes en conflit ; son libellé, `accept_conflicts` (décision 2026-12-08-conflits-en-cases).
        'accept_overlaps' => 'Les réservations sélectionnées seront refusées.',
        'accept_conflicts' => '{1} :count réservation de séjour en conflit sur ces dates|[2,*] :count réservations de séjour en conflit sur ces dates',
        // L'aide de la liste des autres visites du jour (décision 2026-12-08-visites-a-cocher).
        'accept_visits_help' => 'Les réservations sélectionnées seront aussi acceptées.',
        // La note de la liste des autres visites du jour (décision 2026-12-08-visites-meme-jour-note).
        'accept_visits' => '{1} :count autre réservation de visite le même jour|[2,*] :count autres réservations de visite le même jour',
        // Les autres visites du même jour (décision 2026-11-22-accepter-autres-visites).
        'accept_same_day_visits' => '{1} :count autre visite est demandée ce jour-là.|[2,*] :count autres visites sont demandées ce jour-là.',
        'accepted_notice' => ':Request acceptée.',
        'refuse' => 'Refuser',
        'accept_title' => 'Accepter la réservation',
        'accept_submit' => 'Accepter la réservation',
        // Le panneau « Accepter » (décision 2026-12-10-accepter-visite-titre).
        'accept_panel' => ['stay' => 'Accepter le séjour', 'visit' => 'Accepter la visite'],
        'refuse_title' => 'Refuser la réservation',
        'refuse_submit' => 'Refuser la réservation',
        // Le panneau « Refuser » (décision 2026-12-10-refuser-visite-titre).
        'refuse_panel' => ['stay' => 'Refuser le séjour', 'visit' => 'Refuser la visite'],
        'offer_status' => 'Statut',
        'filter_booking_status' => 'Réservation',
    ],
    // Le calendrier d'une annonce (décision 2026-11-19-contrat-calendrier-annonce).
    'calendar' => [
        'title' => 'Calendrier',
        'button' => 'Calendrier',
        // Le jour dans « Bloquer » et sa confirmation (décision 2026-12-02-calendrier-sans-erreur).
        'day_format' => 'dddd D MMMM',
        'block_text' => 'Plus personne ne pourra réserver cette annonce à cette date.',
        'block_text_refuse' => '{1} La réservation en attente ce jour-là sera refusée, et son auteur prévenu.|[2,*] Les :count réservations en attente ce jour-là seront refusées, et leurs auteurs prévenus.',
        'block_submit' => 'Rendre indisponible',
        'block' => 'Rendre indisponible le :date',
        'blocked' => 'Jour rendu indisponible.',
        'unblock' => 'Rendre disponible le :date',
        'unblocked' => 'Jour de nouveau disponible.',
        'block_accepted' => 'Un séjour accepté occupe ce jour : il ne peut pas être rendu indisponible.',
        'block_past' => 'Ce jour est passé.',
        'empty_day' => 'Aucune réservation ce jour-là.',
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
    // Annulée par l'équipe, le compte d'un des deux étant fermé (contrat 2026-12-21-mesures-d-un-signalement).
    'team_cancelled' => [
        'subject' => "Réservation annulée par l'équipe Stay",
        'text' => "Cette réservation a été annulée par l'équipe Stay : le compte de :name a été fermé. Nous sommes désolés pour ce contretemps.",
    ],
    // Un membre a supprimé son compte (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
    'account_deleted' => [
        'subject' => 'La réservation « :offer » est annulée',
        'guest' => 'Votre :request « :offer » est annulée : :name a supprimé son compte. Nous sommes désolés pour ce contretemps.',
        'guest_accepted' => 'Ne versez rien. Votre :request « :offer » est annulée : :name a supprimé son compte. Nous sommes désolés pour ce contretemps. Les paiements se font entre membres : :app ne peut pas les rembourser.',
        'host' => 'La :request de :name pour « :offer » est annulée : ce membre a supprimé son compte. Vos dates sont de nouveau libres.',
    ],
    // Un membre suspendu : l'autre est prévenu, sans un mot sur la suspension (contrat 2026-12-22-suspension-et-reservations).
    'team_unavailable' => [
        'guest' => 'Votre :request « :offer » a été annulée par l\'équipe :app : l\'annonceur n\'est plus disponible. Nous sommes désolés pour ce contretemps.',
        'guest_accepted' => 'Ne versez rien. Votre :request « :offer » a été annulée par l\'équipe :app : l\'annonceur n\'est plus disponible. Nous sommes désolés pour ce contretemps. Les paiements se font entre membres : :app ne peut pas les rembourser.',
        'host' => 'La :request de :name pour « :offer » a été annulée par l\'équipe :app : le client n\'est plus disponible. Vos dates sont de nouveau libres.',
    ],
    // L'annonce désactivée par l'équipe (contrat 2026-12-25-reservations-d-une-annonce-desactivee).
    'team_offer_removed' => [
        'guest' => 'Votre :request « :offer » a été annulée par l\'équipe :app : l\'annonce n\'est plus disponible. Nous sommes désolés pour ce contretemps.',
        'guest_accepted' => 'Ne versez rien. Votre :request « :offer » a été annulée par l\'équipe :app : l\'annonce n\'est plus disponible. Nous sommes désolés pour ce contretemps. Les paiements se font entre membres : :app ne peut pas les rembourser.',
    ],
    // Le même fil, lu par le membre dont parle Stay : la raison d'une annulation, ou l'étape.
    'about_you' => [
        'offer_deactivated' => 'La :request de :name a été annulée par l\'équipe :app : votre annonce est désactivée.',
        'account_suspended' => 'Cette réservation a été annulée par l\'équipe :app : votre compte était suspendu.',
        'account_closed' => 'Cette réservation a été annulée par l\'équipe :app : votre compte a été fermé.',
        'account_deleted' => 'Cette réservation est annulée : vous avez supprimé votre compte.',
        'team_unreachable' => 'L\'équipe :app a prévenu :name que vous n\'étiez plus joignable dans l\'app. Cette réservation n\'est pas annulée.',
        'team_reachable' => 'L\'équipe :app a prévenu :name que vous êtes de nouveau joignable dans l\'app. La réservation continue normalement.',
    ],
    'team_unreachable' => [
        'subject' => 'À propos de votre réservation « :offer »',
        'guest' => ':name n\'est plus joignable dans l\'app. Votre réservation « :offer » n\'est pas annulée. Son téléphone est sur la page de la réservation, sous « Annonceur ».',
        'host' => ':name n\'est plus joignable dans l\'app. Sa réservation pour « :offer » n\'est pas annulée. Son téléphone est sur la page de la réservation, sous « Client ».',
    ],
    'team_reachable' => ':name est de nouveau joignable dans l\'app. La réservation « :offer » continue normalement.',
    'other_offers' => 'Voir d\'autres annonces : :region',
    // La consigne de paiement, au client.
    'payment' => ['label' => 'Paiement', 'guest' => 'Ne versez rien avant d\'être sur place.', 'form' => 'Ne versez rien avant d\'être sur place. Tout paiement entre membres est à vos risques et n\'engage pas :app.', 'host' => 'Ne demandez aucun paiement avant l\'arrivée. Tout paiement entre membres est à vos risques et n\'engage pas :app.'],
    'conversation_step' => [
        'team_unreachable' => 'Message de l\'équipe',
        'team_reachable' => 'Message de l\'équipe',
        'reminder' => 'C’est demain',
        'team_cancelled' => "Annulée par l'équipe",
        'account_deleted' => 'Annulée : compte supprimé',
    ],
    // Une demande sans conversation, sur sa page (décision 2026-12-08-conversations-nettoyage).
    'summary' => [
        'subtitle' => 'Aucun message dans cette réservation.',
    ],
    // La page d'une demande (décision 2026-12-07-page-demande).
    // Le reçu d'une réservation (décision 2026-12-10-calendrier-et-recu).
    'receipt' => [
        'title' => 'Reçu de réservation',
        'reference' => 'Réservation n° :reference',
        'issued' => 'émis le :date',
        'when' => 'Dates',
        'status' => 'Statut',
        'guests' => 'Voyageurs',
        'print' => 'Imprimer',
    ],
    'space' => [
        // La référence de la réservation (décision 2026-12-12-reference-page-et-mails).
        'reference' => 'Référence',
        'discussion' => 'Discussion',
        'dates' => 'Dates',
        'price' => 'Prix',
        'host' => 'Annonceur',
        'view_offer' => 'Voir l\'annonce',
        'open' => 'Voir la réservation',
        // L'avis de l'autre partie sur la page d'une demande (décision 2026-12-08-avis-de-l-autre-partie).
        'arrival' => 'Arrivée',
        // Le calendrier et le reçu (décision 2026-12-10-calendrier-et-recu).
        'add_to_calendar' => 'Ajouter au calendrier',
        'receipt' => 'Reçu',
        'member_review' => 'Avis du client',
        'host_review' => "Avis de l'annonceur",
        // Celui de l'autre, à l'aveugle (décision 2026-12-08-avis-a-l-aveugle).
        'review_hidden' => "Déjà donné : il s'affichera quand vous aurez donné le vôtre.",
    ],
];
