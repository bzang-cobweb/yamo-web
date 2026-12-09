<?php

// Réservations et visites (décision 2026-11-19-contrat-reservations).

return [
    // Les coordonnées d'une demande, une fois acceptée (décision 2026-11-29-consentements).
    'contact_after_acceptance' => 'Visible once the request is accepted',
    'types' => ['stay' => 'Stay', 'visit' => 'Visit'],
    'actions' => ['stay' => 'Book', 'visit' => 'Request a visit', 'any' => 'Request'],
    'statuses' => ['pending' => 'Pending', 'accepted' => 'Accepted', 'refused' => 'Declined', 'cancelled' => 'Cancelled',
        // Enregistrées chaque nuit par booking:complete et booking:expire (décisions 2026-11-22-statut-termine-enregistre
        // et 2026-11-22-statut-expire-enregistre).
        'completed' => 'Completed', 'expired' => 'Expired'],
    // Les libellés des lignes d'une demande (décision 2026-11-20-lignes-demande).
    'lines' => [
        'whatsapp' => 'WhatsApp',
        'whatsapp_write' => 'Write',
        'review' => 'Your review',
        'member' => 'Member',
        'contact' => 'Contact details',
        'phone' => 'Phone',
        'email' => 'Email',
        'address' => 'Address',
        'guests' => 'Guests',
        'price' => 'Price',
        'price_per' => 'Price per :unit',
        'rent' => 'Monthly rent',
        'rent_net' => 'Monthly rent (excl. charges)',
        'days' => 'Duration',
        'total' => 'Total',
        'total_without_charges' => 'Total (excl. charges)',
        'charges' => 'Monthly charges',
        'deposit' => 'Deposit',
        'deposit_months' => '{0} :count months of deposit|{1} :count month of deposit|[2,*] :count months of deposit',
        'advance_months' => '{0} :count months in advance|{1} :count month in advance|[2,*] :count months in advance',
    ],
    // Les dates d'une demande, libellé et valeur (décision 2026-11-20-heures-arrivee-depart).
    'dates' => [
        'arrival' => 'Arrival',
        'departure' => 'Departure',
        'visit' => 'Visit',
        'from' => ':date from :time',
        'until' => ':date by :time',
    ],
    'period' => [
        'stay' => 'from :from to :to',
        'visit' => 'on :date',
        // Une visite avec une seconde date proposée.
    ],
    'own_offer' => 'You cannot send a request on your own offer.',
    // Le bouton d'une demande terminée, et de l'invitation à donner son avis (décision 2026-11-22-avis-apres-demande-terminee).
    // La sortie de booking:complete (décision 2026-11-22-statut-termine-enregistre).
    'completed_count' => ':count request(s) marked as completed.',
    // La sortie de booking:expire (décision 2026-11-22-statut-expire-enregistre).
    'expired_count' => ':count request(s) marked as expired.',
    // Inviter à donner son avis depuis la page d'une demande terminée (décision 2026-11-22-inviter-avis-depuis-la-demande).
    'invite_review' => [
        'button' => 'Invite to review',
        'title' => 'Invite to review',
        'submit' => 'Send the invitation',
        'sent' => 'Invitation sent.',
        // Facultatif, joint à l'invitation (décision 2026-12-08-inviter-avis-message).
        'message' => 'Message',
        'not_possible' => 'The member cannot be invited: the request is not over or they already reviewed.',
    ],
    'review_cta' => 'Leave a review',
    'expired' => 'This request has expired: its date has passed.',
    'not_cancellable' => 'This request can no longer be cancelled.',
    // Décision 2026-12-02-annulation-48-heures.
    'cancel_too_late' => '{1} An accepted booking can no longer be cancelled less than one hour before arrival.|[2,*] An accepted booking can no longer be cancelled less than :count hours before arrival.',
    'already_answered' => 'This request has already been answered.',
    'not_editable' => 'This request already has an answer: it can no longer be edited.',
    'unavailable' => 'These dates are not available: please choose other days.',
    'accept_unavailable' => 'These dates are already taken by an accepted stay or a blocked day: the request cannot be accepted.',
    'overlap_refusal' => 'These dates are already taken.',
    // Sous le titre de la page d'une notification de demande (décision 2026-12-08-notification-demande-sans-menu).
    'thread_type' => 'Request',
    'form' => [
        'stay_title' => 'Book',
        'visit_title' => 'Request a visit',
        // Une meublée : séjour ou visite au choix (décision 2026-12-06-contrat-vente).
        'any_title' => 'Request',
        'type' => 'I am asking for',
        'types' => ['stay' => 'A stay', 'visit' => 'A visit'],
        'sent_any' => 'Request sent. The owner will reply; find it in « My bookings ».',
        'submit_any' => 'Send the request',
        'check_in' => 'Arrival date',
        'check_out' => 'Departure date',
        'visit_date' => 'Preferred date',
        'guests' => 'Guests',
        'message' => 'Message',
        'message_placeholder' => 'Introduce yourself, tell them what you need…',
        'price_help' => ':price; the total appears in the booking details once the request is sent.',
        'submit_stay' => 'Send request',
        'submit_visit' => 'Send request',
        'sent_stay' => 'Stay request sent. Find it, with its total, under “My bookings”.',
        'sent_visit' => 'Visit request sent. The owner will reply.',
        'pending_exists' => 'You already have a pending request for this offer.',
        'own_overlap' => 'You already have a request for this offer on these dates.',
        'edit_title' => 'Edit the :request',
        'save' => 'Save',
        'updated' => ':Request updated.',
        'edit' => 'Edit',
        'too_far' => 'Choose a date within the next :days days.',
    ],
    'answer' => [
        'title' => 'Reply to the request',
        'guest' => 'Requested by',
        'dates' => 'Dates',
        'answer' => 'Your reply',
        'accept' => 'Accept',
        'refuse' => 'Decline',
        'refusal_message' => 'Message',
        // Le message d'une acceptation (décision 2026-11-22-accepter-avec-message).
        'acceptance_message' => 'Message',
        'accept_other_visits' => '{1} Also accept the other visit that day|[2,*] Also accept the :count other visits that day',
        'accept_other_visits_short' => 'Also accept the other visits that day',
        'submit' => 'Send reply',
        'accepted' => ':Request accepted.',
        'refused' => ':Request declined.',
        'sent' => 'Reply sent.',
    ],
    'cancel' => [
        'label' => 'Cancel the :request',
        'confirm' => 'Cancel this request? The owner will be told.',
        'done' => ':Request cancelled.',
        // Depuis la page de la demande (décision 2026-11-21-annuler-depuis-le-detail).
        'button' => 'Cancel',
        'submit' => 'Confirm',
        'message' => 'Message',
        'message_placeholder' => 'Explain why you are cancelling…',
    ],
    'list' => [
        // Le nombre de la liste, sous les filtres (décision 2026-11-22-listes-nombre-en-tete).
        'count' => '{0} No bookings|{1} :count booking|[2,*] :count bookings',
        'mine' => 'My bookings',
        'mine_empty' => 'No requests yet.',
        'received' => 'Bookings received',
        'received_empty' => 'No requests received yet.',
        'guests' => ':count guest(s)',
        'guests_count' => '{1} :count guest|[2,*] :count guests',
        'when_today' => 'Today',
        'when_tomorrow' => 'Tomorrow',
        'when_in' => '[2,*] In :count days',
        'when_ongoing' => 'Ongoing',
    ],
    // The follow-up of a request (decision 2026-11-20-suivi-demande).
    'history' => [
        'received' => ':Request sent',
        'accepted' => ':Request accepted',
        'refused' => ':Request declined',
        'cancelled' => ':Request cancelled',
        'updated' => ':Request changed',
    ],
    // Le titre de la page d'une demande (décision 2026-11-22-detail-titre-sejour-visite).
    'detail_title' => ['stay' => 'Stay request', 'visit' => 'Visit request'],
    // Une demande terminée, sur sa carte de « Messages » (décision 2026-12-09-carte-demande-statut).
    'card_completed' => ['stay' => 'Stay completed', 'visit' => 'Visit completed'],
    'card_expired' => ['stay' => 'Stay request expired', 'visit' => 'Visit request expired'],
    // Le titre de la barre du haut de la page d'une demande (décision 2026-11-22-detail-titre-compose-et-dates).
    'detail' => ['mine' => 'My booking', 'received' => ':Request received', 'lines_title' => ':Request details'],
    // Les messages dans le fil d'une demande (décision 2026-12-04-messages-demande).
    'message' => [
        'write' => 'Write',
        'field' => 'Your message',
        'placeholder' => 'Your message…',
        'submit' => 'Send',
        'sent' => 'Message sent.',
        'subject' => 'Message about « :title »',
    ],
    'notify' => [
        // Le type « Réservation » du filtre des notifications (décision 2026-11-24-notifications-types-reservation-partenaire).
        'filter_type' => 'Booking',
        // Le type d'une notification de demande, par action, sur sa carte et dans le filtre « Type » (décisions
        // 2026-11-22-notification-par-action et 2026-11-22-types-sans-logement) ; `received_own` : sa propre demande.
        // Le type de demande dans chaque titre : « Demande de séjour acceptée » (décision 2026-11-26-titres-type-de-demande).
        'types' => [
            'received' => ':Request received',
            'received_own' => ':Request sent',
            'updated' => ':Request updated',
            'accepted' => ':Request accepted',
            'refused' => ':Request declined',
            'cancelled' => ':Request cancelled',
        ],
        'filter_rental_type' => 'Transaction',
        // Le nombre de personnes d'une demande, dans le texte de la carte.
        'days' => '{1} :count day|[2,*] :count days',
        'people' => '{1} :count person|[2,*] :count people',
        'title' => 'Request',
        'greeting' => 'Hello :name,',
        'salutation' => 'The :app team',
        'requested' => [
            'subject' => ':Request received: :offer',
            'body' => ':guest sent a :request for “:offer” (:period).',
            // Sa propre demande, dans le fil du membre (décision 2026-11-21-reservation-comme-notification).
            'own' => 'You sent a :request for “:offer” (:period).',
            // Le texte de la carte (décision 2026-11-22-textes-visite-sejour) ; un séjour, avec les personnes.
            'summary' => 'A :request for “:offer” (:period) has been recorded.',
            'summary_stay' => 'A :request for “:offer” (:period, :people) has been recorded.',
            'sms' => ':app: :guest sent a :request for “:offer” (:period). Reply in the app.',
        ],
        'accepted' => [
            'subject' => ':Request accepted: :offer',
            'body' => 'Your :request for “:offer” (:period) has been accepted.',
            // Sa propre réponse, dans le fil du propriétaire (décision 2026-11-20-reponse-dans-son-fil).
            'own' => 'You accepted :guest’s :request for “:offer” (:period).',
            // Le texte de la carte, sans le nom de qui agit (décision 2026-11-22-reponse-visite-sejour).
            'summary' => 'Your :request for “:offer” (:period) has been accepted.',
            'summary_stay' => 'Your :request for “:offer” (:period, :people) has been accepted.',
            'sms' => ':app: your :request for “:offer” (:period) has been accepted.',
        ],
        'refused' => [
            'subject' => ':Request declined: :offer',
            'body' => 'Your :request for “:offer” (:period) has been declined.',
            // Sa propre réponse, dans le fil du propriétaire (décision 2026-11-20-reponse-dans-son-fil).
            'own' => 'You declined :guest’s :request for “:offer” (:period).',
            // Le texte de la carte, sans le nom de qui agit (décision 2026-11-22-reponse-visite-sejour).
            'summary' => 'Your :request for “:offer” (:period) has been declined.',
            'summary_stay' => 'Your :request for “:offer” (:period, :people) has been declined.',
            'sms' => ':app: your :request for “:offer” (:period) has been declined.',
        ],
        'cancelled' => [
            'subject' => ':Request cancelled: :offer',
            'body' => ':guest cancelled their :request for “:offer” (:period).',
            'own' => 'You cancelled your :request for “:offer” (:period).',
            // Le texte de la carte, sans le nom de qui agit (décision 2026-11-22-annulation-visite-sejour).
            'summary' => 'The :request for “:offer” (:period) has been cancelled.',
            'summary_stay' => 'The :request for “:offer” (:period, :people) has been cancelled.',
            'sms' => ':app: :guest cancelled their :request for “:offer” (:period).',
        ],
        // La demande modifiée par le membre (décision 2026-11-21-demande-modifiee-notification).
        'updated' => [
            'subject' => ':Request changed: :offer',
            'body' => ':guest changed their :request for “:offer” (:period).',
            'own' => 'You changed your :request for “:offer” (:period).',
            'summary' => 'The :request for “:offer” has been changed (:period).',
            'summary_stay' => 'The :request for “:offer” has been changed (:period, :people).',
            'sms' => ':app: :guest changed their :request for “:offer” (:period). Reply in the app.',
        ],
        'message' => 'Message: :message',
        'open_app' => 'Find your requests in the app, under “:section”.',
        'type_lower' => ['stay' => 'a stay', 'visit' => 'a visit'],
        // L'invitation à donner son avis, le lendemain de la fin (décision 2026-11-22-invitation-avis).
        // Le rappel de la veille (décision 2026-12-02-rappel-la-veille).
        'reminder' => [
            'title' => 'It’s tomorrow',
            'subject' => 'Reminder: “:offer” tomorrow',
            'body' => 'Your stay at “:offer” starts tomorrow (:period).',
            'body_visit' => 'Your visit of “:offer” is tomorrow (:period).',
            'body_host' => ':guest arrives tomorrow at “:offer” (:period).',
            'body_host_visit' => ':guest visits “:offer” tomorrow (:period).',
            'sms' => ':app: your stay at “:offer” starts tomorrow.',
            'sms_visit' => ':app: your visit of “:offer” is tomorrow.',
            'sms_host' => ':app: :guest arrives tomorrow at “:offer”.',
            'sms_host_visit' => ':app: :guest visits “:offer” tomorrow.',
            'sent' => ':count day-before reminder(s) sent.',
        ],
        'review' => [
            'title' => 'Your review',
            'subject' => 'Your review of “:offer”',
            'body' => 'Your stay :period at “:offer”.',
            'body_visit' => 'Your visit of “:offer” (:period) is over. Leave a review.',
            'sms' => ':app: your stay at “:offer” is over. Leave a review in the app.',
            'sms_visit' => ':app: your visit of “:offer” is over. Leave a review in the app.',
            'open_app' => 'Open the app to review the offer.',
            'sent' => ':count review invitation(s) sent.',
        ],
        // « demande de séjour », « demande de visite » : les textes d'une annulation (décision 2026-11-22-annulation-visite-sejour).
        // Le titre d'une carte de demande (décision 2026-12-04-carte-type-abonnement).
        'card_title' => ['stay' => 'Stay request', 'visit' => 'Visit request', 'any' => 'Request'],
        'request_lower' => ['stay' => 'stay request', 'visit' => 'visit request', 'any' => 'request'],
    ],
    'resource' => [
        'singular' => 'Booking',
        'plural' => 'Bookings',
        'offer' => 'Offer',
        'guest' => 'Member',
        'type' => 'Type',
        'check_in' => 'Arrival',
        'check_out' => 'Departure',
        'guests' => 'Guests',
        'show_address' => 'Address shown to the guest',
        'message' => 'Message',
        'total' => 'Total',
        'status' => 'Status',
        'acceptance_message' => 'Acceptance message',
        'refusal_message' => 'Decline message',
        'answered_at' => 'Replied on',
        'cancelled_at' => 'Cancelled on',
        'created_at' => 'Requested on',
    ],
    // Profil : réservations, logements, demandes par logement (décision 2026-11-19-contrat-reservations-logements-profil).
    'profile' => [
        'filter_status' => 'Status',
        // L'ancien « Statut » de « Mes réservations », renommé (décision 2026-11-21-reservations-filtre-statut).
        'filter_booking_type' => 'Stay or visit',
        'filter_period' => 'Period',
        // D'après les dates seulement (décision 2026-11-21-reservations-periode-dates).
        'period_upcoming' => 'Upcoming',
        'period_ongoing' => 'Ongoing',
        'period_past' => 'Past',
        'filter_any' => 'All',
        'filter_upcoming' => 'Upcoming',
        'filter_pending' => 'Pending',
        'filter_past' => 'Past',
        'filter_city' => 'City',
        'filter_offer' => 'Offer',
        'requests_all' => 'Requests',
        // Le lien de « Mon espace », sous « Hôte » (décision 2026-12-08-mon-espace-demandes-recues).
        'received_link' => 'Requests received',
        'requests_count' => '{0} No requests received|{1} :count request received|[2,*] :count requests received',
        'pending_count' => '{1} :count pending booking|[2,*] :count pending bookings',
        'unread_count' => '{1} :count unread notification|[2,*] :count unread notifications',
        'show_address' => 'Show the address',
        'hide_address' => 'Hide the address',
        'address_shown' => 'Address shown to the guest.',
        'address_hidden' => 'Address hidden from the guest.',
        'accept' => 'Accept',
        // Le nombre des autres demandes, sans leurs noms (décision 2026-11-22-accepter-nombre-chevauchements).
        // La note de la liste des demandes en conflit ; son libellé, `accept_conflicts` (décision 2026-12-08-conflits-en-cases).
        'accept_overlaps' => 'The selected requests will be declined.',
        'accept_conflicts' => '{1} :count conflicting stay request for these dates|[2,*] :count conflicting stay requests for these dates',
        // L'aide de la liste des autres visites du jour (décision 2026-12-08-visites-a-cocher).
        'accept_visits_help' => 'The selected requests will also be accepted.',
        // La note de la liste des autres visites du jour (décision 2026-12-08-visites-meme-jour-note).
        'accept_visits' => '{1} :count other visit request on the same day|[2,*] :count other visit requests on the same day',
        // Les autres visites du même jour (décision 2026-11-22-accepter-autres-visites).
        'accept_same_day_visits' => '{1} :count other visit is requested that day.|[2,*] :count other visits are requested that day.',
        'accepted_notice' => ':Request accepted.',
        'refuse' => 'Decline',
        'accept_title' => 'Accept the request',
        'accept_submit' => 'Accept the request',
        'refuse_title' => 'Decline the request',
        'refuse_submit' => 'Decline the request',
        'offer_status' => 'Status',
        'filter_booking_status' => 'Booking',
    ],
    // Le calendrier d'une offre (décision 2026-11-19-contrat-calendrier-offre).
    'calendar' => [
        'title' => 'Calendar',
        'button' => 'Calendar',
        // Le jour dans « Bloquer » et sa confirmation (décision 2026-12-02-calendrier-sans-erreur).
        'day_format' => 'dddd, MMMM D',
        'block' => 'Make :date unavailable',
        'block_confirm' => 'Make :date unavailable? No one will be able to request it.',
        'block_confirm_refuse' => '{1} Make :date unavailable? The pending request on that day will be declined and its author notified.|[2,*] Make :date unavailable? The :count pending requests on that day will be declined and their authors notified.',
        'blocked' => 'Day made unavailable.',
        'unblock' => 'Make :date available',
        'unblocked' => 'Day available again.',
        'block_accepted' => 'An accepted stay takes this day: it cannot be made unavailable.',
        'block_past' => 'This day has passed.',
        'empty_day' => 'No requests on this day.',
        'offer_tags' => [
            'pending' => '{1} :count pending|[2,*] :count pending',
            'accepted' => '{1} :count accepted|[2,*] :count accepted',
        ],
        // Les mêmes mots que les statuts des demandes (décision 2026-12-02-legende-statuts).
        'legend' => [
            'accepted' => 'Accepted',
            'pending' => 'Pending',
            'conflict' => 'Conflict',
            'blocked' => 'Unavailable',
        ],
    ],
    // Les étapes d'une conversation qui ne sont pas un statut (décision 2026-12-09-contrat-sans-notifications).
    'conversation_step' => [
        'reminder' => 'It’s tomorrow',
        'review_invited' => 'Guest’s review requested',
        'guest_review_invited' => 'Guest rating requested',
        'review_given' => 'Guest’s review given',
        'review_updated' => 'Guest’s review edited',
        'guest_review_given' => 'Guest rating given',
        'guest_review_updated' => 'Guest rating edited',
    ],
    // Une demande sans conversation, sur sa page (décision 2026-12-08-conversations-nettoyage).
    'summary' => [
        'subtitle' => 'No messages in this request.',
    ],
    // La page d'une demande (décision 2026-12-07-page-demande).
    'space' => [
        'discussion' => 'Discussion',
        'dates' => 'Dates',
        'price' => 'Price',
        'host' => 'Host',
        'view_offer' => 'View the offer',
        'open' => 'View the request',
        // L'avis de l'autre partie sur la page d'une demande (décision 2026-12-08-avis-de-l-autre-partie).
        'member_review' => "Member's review",
        'host_review' => "Owner's review",
        // Celui de l'autre, à l'aveugle (décision 2026-12-08-avis-a-l-aveugle).
        'review_hidden' => 'Already given: it will show once you have given yours.',
    ],
];
