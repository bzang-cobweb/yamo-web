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
    // Sur la fiche du back-office, annulée tardivement (contrat 2026-12-25-annulation-tardive).
    'cancellation' => ['late' => 'Annulation tardive'],
    // Qui a annulé, au back-office (`BookingCancellationEnum`).
    'cancellation_reasons' => [
        'guest' => 'Par le client',
        'host' => 'Par l\'annonceur',
        'account_closed' => 'Par :app : compte fermé',
        'account_deleted' => 'Compte supprimé par le membre',
        'account_suspended' => 'Par :app : compte suspendu',
        'offer_deactivated' => 'Par :app : annonce désactivée',
        'guest_absent' => 'Par l\'annonceur : le client n\'est pas venu',
        'no_access' => 'Par le client : il n\'a pas pu séjourner',
        'no_access_visit' => 'Par le client : il n\'a pas pu visiter',
    ],
    'already_answered' => 'Cette réservation a déjà une réponse.',
    // Modifiée depuis l'ouverture du panneau (décision 2027-01-01-repondre-a-ce-qu-on-a-lu).
    'answer_changed' => 'Le client vient de modifier sa demande. Fermez ce panneau et relisez-la avant de répondre.',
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
        // La règle de l'annonce, en jours (décision 2026-12-25-regle-d-annulation-en-jours) ; une visite : 1 jour.
        'cancel_rule' => [
            'stay' => '{1} Vous pourrez l\'annuler jusqu\'à 1 jour avant l\'arrivée.|[2,*] Vous pourrez l\'annuler jusqu\'à :count jours avant l\'arrivée.',
            'visit' => 'Vous pourrez l\'annuler jusqu\'à 1 jour avant la visite.',
            'any' => '{1} Vous pourrez l\'annuler jusqu\'à 1 jour avant l\'arrivée ou la visite.|[2,*] Vous pourrez annuler un séjour jusqu\'à :count jours avant l\'arrivée, une visite jusqu\'à 1 jour avant.',
        ],
        // Dans « Récapitulatif », quand ce délai est déjà passé (décision 2027-01-01-ne-plus-pouvoir-annuler-dit-avant) ; 1 jour :
        // une demande modifiée le jour de son arrivée.
        'cancel_too_late' => '{1} Votre arrivée est aujourd\'hui : une fois la réservation acceptée, vous ne pourrez plus l\'annuler.|[2,*] Votre arrivée est dans moins de :count jours : une fois la réservation acceptée, vous ne pourrez plus l\'annuler.',
        'cancel_rule_start' => ['stay' => "l'arrivée", 'visit' => 'la visite'],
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
        'price_help' => ':price.',
        // Le prix avant l'envoi (décision 2026-12-10-prix-des-reserver).
        'price_help_deposit' => ':price · Caution : :deposit.',
        // La seconde étape d'un séjour (contrat 2026-12-28-total-avant-envoi).
        'total_title' => 'Récapitulatif',
        'discount_line' => 'Réduction de :percent %',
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
        // Durée minimum (décision 2026-12-11-duree-minimum-et-prevenance).
        'min_days' => 'Séjour de :days jours au moins.',
        'max_guests_help' => ':count au maximum, enfants compris.',
        'max_guests' => '{1} Ce logement accueille :count voyageur au maximum.|[2,*] Ce logement accueille :count voyageurs au maximum.',
        // Jamais le jour même (décision 2026-12-25-pas-de-reservation-le-jour-meme).
        'too_early' => 'Choisissez une date à partir du :date.',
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
            'body' => ':guest a annulé sa :request pour « :offer » (:period).',
            'own' => 'Vous avez annulé votre :request pour « :offer » (:period).',
            // Le texte de la carte, sans le nom de qui agit (décision 2026-11-22-annulation-visite-sejour).
            'summary' => 'La :request pour « :offer » (:period) a été annulée.',
            'summary_stay' => 'La :request pour « :offer » (:period, :people) a été annulée.',
            'sms' => ':app : :guest a annulé sa :request pour « :offer » (:period).',
        ],
        // Annulée par l'annonceur, au client (contrat 2026-12-25-annulation-tardive).
        'cancelled_by_host' => [
            'subject' => ':Request annulée : :offer',
            'body' => 'Ne versez rien. :late:host a annulé votre :request pour « :offer » (:period).',
            'own' => 'Vous avez annulé la :request de :guest pour « :offer » (:period).',
            'sms' => ':app : Ne versez rien. :late:host a annulé votre :request pour « :offer » (:period).',
        ],
        // Le séjour n'a pas eu lieu : dit par l'annonceur, au client ; par le client, à l'annonceur (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
        'guest_absent' => [
            'subject' => ':Request annulée : :offer',
            'body' => ':host a indiqué que vous n\'êtes pas venu à « :offer » (:period). La réservation est annulée. Si c\'est faux, contestez jusqu\'au :deadline, depuis la page de la réservation. Sans contestation, cette absence pourra être comptée et montrée à d\'autres membres.',
            'own' => 'Vous avez indiqué que :guest n\'est pas venu à « :offer » (:period).',
            'sms' => ':app : :host a indiqué que vous n\'êtes pas venu à « :offer » (:period). Si c\'est faux, contestez dans l\'app jusqu\'au :deadline.',
        ],
        'no_access' => [
            'subject' => ':Request annulée : :offer',
            'body' => ':guest a indiqué ne pas avoir pu séjourner à « :offer » (:period). La réservation est annulée et les nuits restantes sont de nouveau libres. Si c\'est faux, contestez jusqu\'au :deadline, depuis la page de la réservation. Sans contestation, cette absence pourra être comptée et montrée à d\'autres membres.',
            'own' => 'Vous avez indiqué ne pas avoir pu séjourner à « :offer » (:period).',
            'sms' => ':app : :guest a indiqué ne pas avoir pu séjourner à « :offer » (:period). Si c\'est faux, contestez dans l\'app jusqu\'au :deadline.',
        ],
        // Une visite : pas de nuits (décision 2026-12-26-visite-qui-n-a-pas-eu-lieu).
        'no_access_visit' => [
            'subject' => ':Request annulée : :offer',
            'body' => ':guest a indiqué ne pas avoir pu visiter « :offer » (:period). La réservation est annulée. Si c\'est faux, contestez jusqu\'au :deadline, depuis la page de la réservation. Sans contestation, cette absence pourra être comptée et montrée à d\'autres membres.',
            'own' => 'Vous avez indiqué ne pas avoir pu visiter « :offer » (:period).',
            'sms' => ':app : :guest a indiqué ne pas avoir pu visiter « :offer » (:period). Si c\'est faux, contestez dans l\'app jusqu\'au :deadline.',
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
    // Annulée par l'équipe : dans le fil, où Stay signe déjà, puis en e-mail et SMS (décision 2026-12-26-stay-ne-se-nomme-pas-dans-le-fil).
    'cancelled_by_team' => ['thread' => 'est annulée', 'alert' => 'a été annulée par l\'équipe :app'],
    // Annulée par l'équipe, le compte d'un des deux étant fermé (contrat 2026-12-21-mesures-d-un-signalement).
    'team_cancelled' => [
        'subject' => "Réservation annulée par l'équipe Stay",
        'text' => 'Cette réservation :cancelled : le compte de :name a été fermé. Nous sommes désolés pour ce contretemps.',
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
        'guest' => 'Votre :request « :offer » :cancelled : l\'annonceur n\'est plus disponible. Nous sommes désolés pour ce contretemps.',
        'guest_accepted' => 'Ne versez rien. Votre :request « :offer » :cancelled : l\'annonceur n\'est plus disponible. Nous sommes désolés pour ce contretemps. Les paiements se font entre membres : :app ne peut pas les rembourser.',
        'host' => 'La :request de :name pour « :offer » :cancelled : le client n\'est plus disponible. Vos dates sont de nouveau libres.',
    ],
    // L'annonce désactivée par l'équipe (contrat 2026-12-25-reservations-d-une-annonce-desactivee).
    'team_offer_removed' => [
        'guest' => 'Votre :request « :offer » :cancelled : l\'annonce n\'est plus disponible. Nous sommes désolés pour ce contretemps.',
        'guest_accepted' => 'Ne versez rien. Votre :request « :offer » :cancelled : l\'annonce n\'est plus disponible. Nous sommes désolés pour ce contretemps. Les paiements se font entre membres : :app ne peut pas les rembourser.',
    ],
    // Le même fil, lu par le membre dont parle Stay : la raison d'une annulation, ou l'étape.
    'about_you' => [
        'offer_deactivated' => 'La :request de :name est annulée : votre annonce est désactivée.',
        'account_suspended' => 'Cette réservation est annulée : votre compte était suspendu.',
        'account_closed' => 'Cette réservation est annulée : votre compte a été fermé.',
        'account_deleted' => 'Cette réservation est annulée : vous avez supprimé votre compte.',
        'team_unreachable' => 'Nous avons prévenu :name que vous n\'étiez plus joignable dans l\'app. Cette réservation n\'est pas annulée.',
        'team_reachable' => 'Nous avons prévenu :name que vous êtes de nouveau joignable dans l\'app. La réservation continue normalement.',
    ],
    'team_unreachable' => [
        'subject' => 'À propos de votre réservation « :offer »',
        'guest' => ':name n\'est plus joignable dans l\'app. Votre réservation « :offer » n\'est pas annulée. Son téléphone est sur la page de la réservation, sous « Annonceur ».',
        'host' => ':name n\'est plus joignable dans l\'app. Sa réservation pour « :offer » n\'est pas annulée. Son téléphone est sur la page de la réservation, sous « Client ».',
    ],
    'team_reachable' => ':name est de nouveau joignable dans l\'app. La réservation « :offer » continue normalement.',
    // Un séjour qui n'a pas eu lieu, sa contestation et la décision de l'équipe (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
    'no_stay' => [
        // Sur la page, en rouge avant les blocs : à celui qui est mis en cause, puis à celui qui l'a dit.
        'told' => [
            'other' => ['guest_absent' => 'L\'annonceur dit que vous n\'êtes pas venu', 'no_access' => 'Le client dit qu\'il n\'a pas pu séjourner'],
            'mine' => ['guest_absent' => 'Vous avez dit que le client n\'est pas venu', 'no_access' => 'Vous avez dit que vous n\'avez pas pu séjourner'],
        ],
        'buttons' => [
            'host' => 'Le client n\'est pas venu',
            'guest' => 'Je n\'ai pas pu séjourner',
        ],
        'message_placeholder' => 'Expliquez ce qui s\'est passé…',
        'warning' => 'C\'est sans retour de votre part. Les nuits restantes se libèrent, aucun avis ne sera possible, et l\'autre pourra contester auprès de l\'équipe :app.',
        'report_hint' => 'Si le logement ne correspond pas à l\'annonce, vous pouvez aussi la signaler.',
        'done' => 'C\'est enregistré. L\'autre membre est prévenu.',
        'not_declarable' => 'Cela ne peut se dire que du jour de l\'arrivée à deux jours après, au plus tard le jour du départ.',
        'contest' => 'Contester',
        'contest_placeholder' => 'Expliquez pourquoi c\'est faux…',
        'contest_note' => 'L\'équipe :app lira votre message et décidera. En attendant, rien ne change. Vous ne pouvez contester qu\'une fois.',
        'contest_done' => 'Contestation envoyée. L\'équipe vous répondra.',
        'not_contestable' => 'Cette réservation ne peut pas, ou plus, être contestée.',
        'already_decided' => 'Cette contestation a déjà une décision.',
        'rebooked' => 'Des nuits de ce séjour ont été relouées : il pourra être rétabli après sa fin prévue, le :date.',
        'steps' => [
            'guest_absent' => 'Le client n\'est pas venu',
            'no_access' => 'Le client n\'a pas pu séjourner',
            'no_stay_contested' => 'Contestation envoyée',
            'no_stay_confirmed' => 'Absence confirmée',
            'no_stay_restored' => 'Réservation rétablie',
        ],
        'states' => [
            'contestable' => 'Si c\'est faux, contestez jusqu\'au :date. Sans contestation, cette absence pourra être comptée et montrée à d\'autres membres.',
            'contested' => 'Contestée : l\'équipe :app examine.',
            'confirmed' => 'Confirmé par l\'équipe :app.',
        ],
        'contested' => [
            'subject' => 'Séjour à « :offer » : contestation',
            'text' => ':name conteste ce que vous avez indiqué sur le séjour à « :offer ». L\'équipe :app examine. Vous pouvez répondre dans le fil de la réservation.',
        ],
        'decided' => [
            'subject' => 'Séjour à « :offer » : décision de l\'équipe',
            'confirmed' => 'L\'équipe :app confirme que le séjour à « :offer » n\'a pas eu lieu. La réservation reste annulée, sans avis possible. Cette absence pourra être comptée et montrée à d\'autres membres. Cette décision est définitive.',
            'restored' => 'L\'équipe :app a rétabli la réservation du séjour à « :offer » : elle est de nouveau acceptée. Cette décision est définitive.',
            'restored_over' => 'L\'équipe :app a rétabli le séjour à « :offer » : il est terminé, et les avis sont ouverts jusqu\'au :deadline. Cette décision est définitive.',
        ],
        'decisions' => [
            'confirmed' => 'Confirmé : le séjour n\'a pas eu lieu',
            'restored' => 'Rétablie',
        ],
        'admin' => [
            'section' => 'Séjour contesté',
            'contested_at' => 'Contesté le',
            'contested_by' => 'Contesté par',
            'message' => 'Message de la contestation',
            'decision' => 'Décision',
            'pending' => 'À traiter',
            'decided' => 'Traitées',
            'decided_at' => 'Décidé le',
            'decided_by' => 'Décidé par',
            'note' => 'Mot de l\'équipe',
            'filter' => 'Contestées',
            'badge' => 'Contestations à traiter',
            'confirm' => 'Confirmer',
            'restore' => 'Rétablir',
            'confirm_help' => 'Le séjour n\'a pas eu lieu : la réservation reste annulée. Les deux membres sont prévenus. Elle pourra être comptée parmi les absences que lisent d\'autres membres. C\'est définitif.',
            'restore_help' => 'La réservation redevient acceptée, ou terminée si sa fin est passée, et les deux membres pourront donner leur avis. Ils sont prévenus. C\'est définitif.',
            'note_help' => 'Facultatif, envoyé aux deux membres.',
            'done' => 'Décision enregistrée. Les deux membres sont prévenus.',
        ],
    ],
    // Une visite qui n'a pas eu lieu : seulement ce qui diffère de `no_stay` (décision 2026-12-26-visite-qui-n-a-pas-eu-lieu).
    'no_visit' => [
        'told' => ['other' => ['no_access' => 'Le client dit qu\'il n\'a pas pu visiter'], 'mine' => ['no_access' => 'Vous avez dit que vous n\'avez pas pu visiter']],
        'buttons' => ['guest' => 'Je n\'ai pas pu visiter'],
        'warning' => 'C\'est sans retour de votre part. La visite sera annulée, et l\'autre pourra contester auprès de l\'équipe :app.',
        'report_hint' => 'Si le bien ne correspond pas à l\'annonce, vous pouvez aussi la signaler.',
        'not_declarable' => 'Cela ne peut se dire que du jour de la visite à deux jours après.',
        'steps' => [
            'no_access' => 'Le client n\'a pas pu visiter',
        ],
        'contested' => [
            'subject' => 'Visite de « :offer » : contestation',
            'text' => ':name conteste ce que vous avez indiqué sur la visite de « :offer ». L\'équipe :app examine. Vous pouvez répondre dans le fil de la réservation.',
        ],
        'decided' => [
            'subject' => 'Visite de « :offer » : décision de l\'équipe',
            'confirmed' => 'L\'équipe :app confirme que la visite de « :offer » n\'a pas eu lieu. La réservation reste annulée. Cette absence pourra être comptée et montrée à d\'autres membres. Cette décision est définitive.',
            'restored' => 'L\'équipe :app a rétabli la visite de « :offer » : elle est de nouveau acceptée. Cette décision est définitive.',
            'restored_over' => 'L\'équipe :app a rétabli la visite de « :offer » : elle est terminée. Cette décision est définitive.',
        ],
        'decisions' => ['confirmed' => 'Confirmé : la visite n\'a pas eu lieu'],
        'admin' => [
            'section' => 'Visite contestée',
            'confirm_help' => 'La visite n\'a pas eu lieu : la réservation reste annulée. Les deux membres sont prévenus. Elle pourra être comptée parmi les absences que lisent d\'autres membres. C\'est définitif.',
            'restore_help' => 'La visite redevient acceptée, ou terminée si son jour est passé. Les deux membres sont prévenus. C\'est définitif.',
        ],
    ],
    // Les absences établies d'un membre, lues par l'autre avant de réserver ou de répondre (contrat 2026-12-26-absences-visibles).
    'missed' => [
        'block' => 'Absences',
        'host' => ['stay' => 'Cet annonceur n\'a pas honoré :count séjours.', 'visit' => 'Cet annonceur a été absent à :count visites.'],
        'guest' => ['stay' => 'Ce client n\'a pas honoré :count séjours.', 'visit' => 'Ce client a été absent à :count visites.'],
        'profile' => ['stay' => 'Séjours non honorés', 'visit' => 'Absent à des visites'],
    ],
    'other_offers' => 'Voir d\'autres annonces',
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
        'review_hidden_until' => "Déjà donné : il s'affichera après le :date.",
    ],
];
