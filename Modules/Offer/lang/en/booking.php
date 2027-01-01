<?php

// Réservations et visites (décision 2026-11-19-contrat-reservations).

return [
    // Les coordonnées d'une demande, une fois acceptée (décision 2026-11-29-consentements).
    'contact_after_acceptance' => 'Visible once the booking is accepted',
    'types' => ['stay' => 'Stay', 'visit' => 'Visit'],
    'actions' => ['stay' => 'Book', 'visit' => 'Book a visit', 'any' => 'Book'],
    'statuses' => ['pending' => 'Pending', 'accepted' => 'Accepted', 'refused' => 'Declined', 'cancelled' => 'Cancelled',
        // Enregistrées chaque nuit par booking:complete et booking:expire (décisions 2026-11-22-statut-termine-enregistre
        // et 2026-11-22-statut-expire-enregistre).
        'completed' => 'Completed', 'expired' => 'Expired'],
    // Les libellés des lignes d'une demande (décision 2026-11-20-lignes-demande).
    'lines' => [
        'whatsapp' => 'WhatsApp',
        'whatsapp_write' => 'Write',
        'review' => 'Your review',
        'member' => 'Guest',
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
        'discount' => 'Discount',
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
    'own_offer' => 'You cannot book your own offer.',
    // Le bouton d'une demande terminée, et de l'invitation à donner son avis (décision 2026-11-22-avis-apres-demande-terminee).
    // La sortie de booking:complete (décision 2026-11-22-statut-termine-enregistre).
    'completed_count' => ':count booking(s) marked as completed.',
    // La sortie de booking:expire (décision 2026-11-22-statut-expire-enregistre).
    'expired_count' => ':count booking(s) marked as expired.',
    // Inviter à donner son avis depuis la page d'une demande terminée (décision 2026-11-22-inviter-avis-depuis-la-demande).
    'invite_review' => [
        'button' => 'Invite to review',
        'title' => 'Invite to review',
        'submit' => 'Send the invitation',
        'sent' => 'Invitation sent.',
        // Facultatif, joint à l'invitation (décision 2026-12-08-inviter-avis-message).
        'message' => 'Message',
        'not_possible' => 'The guest cannot be invited: the booking is not over or they already reviewed.',
    ],
    'review_cta' => 'Leave a review',
    'expired' => 'This booking has expired: its date has passed.',
    'not_cancellable' => 'This booking can no longer be cancelled.',
    // Sur la fiche du back-office, annulée tardivement (contrat 2026-12-25-annulation-tardive).
    'cancellation' => ['late' => 'Late cancellation'],
    // Qui a annulé, au back-office (`BookingCancellationEnum`).
    'cancellation_reasons' => [
        'guest' => 'By the guest',
        'host' => 'By the advertiser',
        'account_closed' => 'By :app: account closed',
        'account_deleted' => 'Account deleted by the member',
        'account_suspended' => 'By :app: account suspended',
        'offer_deactivated' => 'By :app: listing deactivated',
        'guest_absent' => 'By the advertiser: the guest did not come',
        'no_access' => 'By the guest: they could not stay',
        'no_access_visit' => 'By the guest: they could not visit',
    ],
    'already_answered' => 'This booking has already been answered.',
    // Modifiée depuis l'ouverture du panneau (décision 2027-01-01-repondre-a-ce-qu-on-a-lu).
    'answer_changed' => 'The guest has just changed their request. Close this panel and read it again before answering.',
    'not_editable' => 'This booking already has an answer: it can no longer be edited.',
    'unavailable' => 'These dates are not available: please choose other days.',
    'accept_unavailable' => 'These dates are already taken by an accepted stay or a blocked day: the booking cannot be accepted.',
    'overlap_refusal' => 'These dates are already taken.',
    'offer_unavailable' => 'The listing is no longer available.',
    // Sous le titre de la page d'une notification de demande (décision 2026-12-08-notification-demande-sans-menu).
    'thread_type' => 'Booking',
    'form' => [
        // Le titre du panneau « Modifier » (décision 2026-12-10-modifier-reservation-titre).
        'edit_panel' => ['stay' => 'Edit the stay', 'visit' => 'Edit the visit'],
        // La règle d'annulation, en note (décision 2026-12-10-reservation-regle-annulation).
        // La règle de l'annonce, en jours (décision 2026-12-25-regle-d-annulation-en-jours) ; une visite : 1 jour.
        'cancel_rule' => [
            'stay' => '{1} You can cancel it until 1 day before arrival.|[2,*] You can cancel it until :count days before arrival.',
            'visit' => 'You can cancel it until 1 day before the visit.',
            'any' => '{1} You can cancel it until 1 day before arrival or the visit.|[2,*] You can cancel a stay until :count days before arrival, a visit until 1 day before.',
        ],
        // Dans « Récapitulatif », quand ce délai est déjà passé (décision 2027-01-01-ne-plus-pouvoir-annuler-dit-avant) ; 1 jour :
        // une demande modifiée le jour de son arrivée.
        'cancel_too_late' => '{1} You arrive today: once the booking is accepted, you will no longer be able to cancel it.|[2,*] You arrive in less than :count days: once the booking is accepted, you will no longer be able to cancel it.',
        'cancel_rule_start' => ['stay' => 'arrival', 'visit' => 'the visit'],
        'stay_title' => 'Book',
        'visit_title' => 'Book a visit',
        // Une meublée : séjour ou visite au choix (décision 2026-12-06-contrat-vente).
        'any_title' => 'Book',
        'type' => 'I am asking for',
        'types' => ['stay' => 'A stay', 'visit' => 'A visit'],
        'sent_any' => 'Booking sent. The advertiser will reply; find it in « My bookings ».',
        'submit_any' => 'Send the booking',
        'check_in' => 'Arrival date',
        'check_out' => 'Departure date',
        'visit_date' => 'Preferred date',
        'guests' => 'Guests',
        'message' => 'Message',
        'message_placeholder' => 'Introduce yourself, tell them what you need…',
        'price_help' => ':price.',
        // Le prix avant l'envoi (décision 2026-12-10-prix-des-reserver).
        'price_help_deposit' => ':price · Deposit: :deposit.',
        // La seconde étape d'un séjour (contrat 2026-12-28-total-avant-envoi).
        'total_title' => 'Summary',
        'discount_line' => ':percent% discount',
        'move_in_help' => 'Rent: :rent · on moving in: :parts, that is :total.',
        'and' => ' and ',
        'without_charges' => ' (excluding charges)',
        'submit_stay' => 'Send booking',
        'submit_visit' => 'Send booking',
        'sent_stay' => 'Stay booking sent. Find it, with its total, under “My bookings”.',
        'sent_visit' => 'Visit booking sent. The advertiser will reply.',
        'pending_exists' => 'You already have a pending booking for this offer.',
        'own_overlap' => 'You already have a booking for this offer on these dates.',
        'edit_title' => 'Edit the :request',
        'save' => 'Save',
        'updated' => ':Request updated.',
        'edit' => 'Edit',
        'too_far' => 'Choose a date within the next :days days.',
        // Réductions (décision 2026-12-11-reductions-semaine-mois).
        'discount' => 'Discount: :list.',
        'discount_from' => ':percent% from :days days',
        // Durée minimum (décision 2026-12-11-duree-minimum-et-prevenance).
        'min_days' => 'Stay of at least :days days.',
        'max_guests_help' => ':count at most, including children.',
        'max_guests' => '{1} This place hosts :count guest at most.|[2,*] This place hosts :count guests at most.',
        // Jamais le jour même (décision 2026-12-25-pas-de-reservation-le-jour-meme).
        'too_early' => 'Choose a date from :date.',
    ],
    'answer' => [
        'title' => 'Reply to the booking',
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
        // Le titre du panneau (décision 2026-12-10-annuler-visite-titre).
        'panel' => ['stay' => 'Cancel the stay', 'visit' => 'Cancel the visit'],
        'label' => 'Cancel the :request',
        'confirm' => 'Cancel this booking? The advertiser will be told.',
        'done' => ':Request cancelled.',
        // Depuis la page de la demande (décision 2026-11-21-annuler-depuis-le-detail).
        'button' => 'Cancel',
        'message' => 'Message',
        'message_placeholder' => 'Explain why you are cancelling…',
        // Ce que lit l'annonceur avant d'annuler, puis, tardive, ce que verra l'autre (contrat 2026-12-25-annulation-tardive).
        'host_note' => 'A cancellation is final. The dates will be free again: block them in the calendar if the home is not available.',
        'late' => '{1} :Start is less than one hour away:|[2,*] :Start is less than :count hours away:',
        'late_days' => '{1} :Start is less than one day away:|[2,*] :Start is less than :count days away:',
        'late_host' => 'the guest will see that the cancellation is late.',
    ],
    'list' => [
        // Sous « Filtres », la liste et sa période (décision 2026-12-18-filtres-sous-titre-periode).
        'filters_period' => [
            'mine' => ['today' => 'My bookings today', 'upcoming' => 'My upcoming bookings', 'past' => 'My past bookings'],
            'received' => ['today' => 'Bookings received today', 'upcoming' => 'Upcoming bookings received', 'past' => 'Past bookings received'],
        ],
        // Le nombre de la liste, sous les filtres (décision 2026-11-22-listes-nombre-en-tete).
        'count' => '{0} No bookings|{1} :count booking|[2,*] :count bookings',
        'mine' => 'My bookings',
        'mine_empty' => 'No bookings yet.',
        'received' => 'Bookings received',
        'received_empty' => 'No bookings received yet.',
        'guests' => ':count guest(s)',
        'guests_count' => '{1} :count guest|[2,*] :count guests',
        // L'échéance d'une réservation acceptée, en pastille (décision 2026-12-12-pastille-echeance-hote-voyageur).
        'when' => [
            'arrival_today' => 'Arrival today',
            'arrival_tomorrow' => 'Arrival tomorrow',
            'arrival_in' => '[2,*] Arrival in :count days',
            'departure_today' => 'Departure today',
            'ongoing' => 'Ongoing',
            'visit_today' => 'Visit today',
            'visit_tomorrow' => 'Visit tomorrow',
            'visit_in' => '[2,*] Visit in :count days',
        ],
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
    'detail_title' => ['stay' => 'Stay booking', 'visit' => 'Visit booking'],
    // Une demande terminée, sur sa carte de « Messages » (décision 2026-12-09-carte-demande-statut).
    'card_completed' => ['stay' => 'Stay completed', 'visit' => 'Visit completed'],
    'card_expired' => ['stay' => 'Stay booking expired', 'visit' => 'Visit booking expired'],
    // Le titre de la barre du haut de la page d'une demande (décision 2026-11-22-detail-titre-compose-et-dates).
    'detail' => ['mine' => 'My booking', 'menu_owner' => 'Booking', 'received' => ':Request received', 'lines_title' => ':Request details'],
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
        // Le rappel à l'hôte d'une réservation sans réponse (décision 2026-12-10-delai-de-reponse).
        // A request that expired unanswered, to the member and the host (decision 2026-12-12-avertir-expiration).
        'expired' => [
            'subject' => 'Your :request for “:offer” has expired',
            'body' => 'The advertiser did not answer your :request for “:offer” (:period) in time: it has expired. You can make another one.',
            'sms' => ':app: your :request for “:offer” has expired, the advertiser did not answer in time.',
            'subject_host' => 'The :request from :guest has expired',
            'body_host' => 'You did not answer the :request from :guest for “:offer” (:period) in time: it has expired.',
            'sms_host' => ':app: the :request from :guest for “:offer” expired without your answer.',
            'button' => 'View the booking',
        ],
        // À la fin d'un SMS de réservation, sa référence (décision 2026-12-12-reference-sms).
        'sms_reference' => 'Ref. :reference',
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
        'title' => 'Booking',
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
        // Annulée par l'annonceur, au client (contrat 2026-12-25-annulation-tardive).
        'cancelled_by_host' => [
            'subject' => ':Request cancelled: :offer',
            'body' => 'Do not pay anything. :late:host cancelled your :request for “:offer” (:period).',
            'own' => 'You cancelled the :request of :guest for “:offer” (:period).',
            'sms' => ':app: Do not pay anything. :late:host cancelled your :request for “:offer” (:period).',
        ],
        // Le séjour n'a pas eu lieu : dit par l'annonceur, au client ; par le client, à l'annonceur (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
        'guest_absent' => [
            'subject' => ':Request cancelled: :offer',
            'body' => ':host said that you did not come to “:offer” (:period). The booking is cancelled. If this is wrong, contest it until :deadline, from the booking page. If it is not contested, this absence may be counted and shown to other members.',
            'own' => 'You said that :guest did not come to “:offer” (:period).',
            'sms' => ':app: :host said that you did not come to “:offer” (:period). If this is wrong, contest it in the app until :deadline.',
        ],
        'no_access' => [
            'subject' => ':Request cancelled: :offer',
            'body' => ':guest said they could not stay at “:offer” (:period). The booking is cancelled and the remaining nights are free again. If this is wrong, contest it until :deadline, from the booking page. If it is not contested, this absence may be counted and shown to other members.',
            'own' => 'You said you could not stay at “:offer” (:period).',
            'sms' => ':app: :guest said they could not stay at “:offer” (:period). If this is wrong, contest it in the app until :deadline.',
        ],
        // Une visite : pas de nuits (décision 2026-12-26-visite-qui-n-a-pas-eu-lieu).
        'no_access_visit' => [
            'subject' => ':Request cancelled: :offer',
            'body' => ':guest said they could not visit “:offer” (:period). The booking is cancelled. If this is wrong, contest it until :deadline, from the booking page. If it is not contested, this absence may be counted and shown to other members.',
            'own' => 'You said you could not visit “:offer” (:period).',
            'sms' => ':app: :guest said they could not visit “:offer” (:period). If this is wrong, contest it in the app until :deadline.',
        ],
        // En tête de l'objet, du texte et du SMS d'une annulation tardive.
        'late' => ['subject' => 'Late cancellation ·', 'text' => 'Late cancellation.'],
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
        'open_app' => 'Find your bookings in the app, under “:section”.',
        'type_lower' => ['stay' => 'a stay', 'visit' => 'a visit'],
        // L'invitation à donner son avis, le lendemain de la fin (décision 2026-11-22-invitation-avis).
        // Le rappel de la veille (décision 2026-12-02-rappel-la-veille).
        'answer_reminder' => [
            'subject' => ':guest\'s booking is waiting for your answer',
            'body' => ':guest\'s booking for “:offer” (:period) is still waiting for your answer. You can accept or decline it.',
            'button' => 'Answer',
            'sms' => ':app: :guest\'s booking for “:offer” is still waiting for your answer in the app.',
            'sent' => ':count answer reminder(s) sent.',
        ],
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
            // Au client, les instructions d'arrivée (décision 2026-12-11-rappel-instructions-arrivee).
            'arrival' => 'Arrival instructions: :instructions',
            'sms_arrival' => 'The arrival instructions are in the app.',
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
        'card_title' => ['stay' => 'Stay booking', 'visit' => 'Visit booking', 'any' => 'Booking'],
        'request_lower' => ['stay' => 'stay booking', 'visit' => 'visit booking', 'any' => 'booking'],
    ],
    'resource' => [
        'singular' => 'Booking',
        'plural' => 'Bookings',
        'offer' => 'Offer',
        'guest' => 'Guest',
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
        'cancellation' => 'Cancellation',
        'cancel_message' => 'Reason for the cancellation',
        'created_at' => 'Requested on',
    ],
    // Profil : réservations, logements, demandes par logement (décision 2026-11-19-contrat-reservations-logements-profil).
    'profile' => [
        'filter_status' => 'Status',
        // L'ancien « Statut » de « Mes réservations », renommé (décision 2026-11-21-reservations-filtre-statut).
        'filter_booking_type' => 'Stay or visit',
        'filter_period' => 'Period',
        // D'après les dates seulement (décision 2026-11-21-reservations-periode-dates).
        // Le titre de la liste selon la période (décision 2026-12-11-titres-par-periode).
        'period_count' => ['today' => '{0} No bookings today|{1} :count booking today|[2,*] :count bookings today', 'upcoming' => '{0} No upcoming bookings|{1} :count upcoming booking|[2,*] :count upcoming bookings', 'past' => '{0} No past bookings|{1} :count past booking|[2,*] :count past bookings'],
        'period_today' => 'Today',
        // Le résumé du jour de l'hôte (décision 2026-12-10-vue-aujourd-hui-hote).
        'today' => ['summary' => ':parts', 'arrivals' => '{1} :count arrival|[2,*] :count arrivals', 'departures' => '{1} :count departure|[2,*] :count departures', 'ongoing' => '{1} :count ongoing|[2,*] :count ongoing', 'visits' => '{1} :count visit|[2,*] :count visits'],
        'period_upcoming' => 'Upcoming',
        'period_past' => 'Past',
        'filter_any' => 'All',
        'filter_upcoming' => 'Upcoming',
        'filter_pending' => 'Pending',
        'filter_past' => 'Past',
        'filter_city' => 'City',
        'filter_offer' => 'Offer',
        'requests_all' => 'Bookings',
        // Le lien de « Mon espace », sous « Hôte » (décision 2026-12-08-mon-espace-demandes-recues).
        'received_link' => 'Bookings received',
        'requests_count' => '{0} No bookings received|{1} :count booking received|[2,*] :count bookings received',
        'pending_count' => '{1} :count pending booking|[2,*] :count pending bookings',
        'unread_count' => '{1} :count unread message|[2,*] :count unread messages',
        'show_address' => 'Show the address',
        'hide_address' => 'Hide the address',
        'address_shown' => 'Address shown to the guest.',
        'address_hidden' => 'Address hidden from the guest.',
        'accept' => 'Accept',
        // Le nombre des autres demandes, sans leurs noms (décision 2026-11-22-accepter-nombre-chevauchements).
        // La note de la liste des demandes en conflit ; son libellé, `accept_conflicts` (décision 2026-12-08-conflits-en-cases).
        'accept_overlaps' => 'The selected bookings will be declined.',
        'accept_conflicts' => '{1} :count conflicting stay booking for these dates|[2,*] :count conflicting stay bookings for these dates',
        // L'aide de la liste des autres visites du jour (décision 2026-12-08-visites-a-cocher).
        'accept_visits_help' => 'The selected bookings will also be accepted.',
        // La note de la liste des autres visites du jour (décision 2026-12-08-visites-meme-jour-note).
        'accept_visits' => '{1} :count other visit booking on the same day|[2,*] :count other visit bookings on the same day',
        // Les autres visites du même jour (décision 2026-11-22-accepter-autres-visites).
        'accept_same_day_visits' => '{1} :count other visit is requested that day.|[2,*] :count other visits are requested that day.',
        'accepted_notice' => ':Request accepted.',
        'refuse' => 'Decline',
        'accept_title' => 'Accept the booking',
        'accept_submit' => 'Accept the booking',
        // Le panneau « Accepter » (décision 2026-12-10-accepter-visite-titre).
        'accept_panel' => ['stay' => 'Accept the stay', 'visit' => 'Accept the visit'],
        'refuse_title' => 'Decline the booking',
        'refuse_submit' => 'Decline the booking',
        // Le panneau « Refuser » (décision 2026-12-10-refuser-visite-titre).
        'refuse_panel' => ['stay' => 'Decline the stay', 'visit' => 'Decline the visit'],
        'offer_status' => 'Status',
        'filter_booking_status' => 'Booking',
    ],
    // Le calendrier d'une offre (décision 2026-11-19-contrat-calendrier-offre).
    'calendar' => [
        'title' => 'Calendar',
        'button' => 'Calendar',
        // Le jour dans « Bloquer » et sa confirmation (décision 2026-12-02-calendrier-sans-erreur).
        'day_format' => 'dddd, MMMM D',
        'block_text' => 'No one will be able to book this offer on this date any more.',
        'block_text_refuse' => '{1} The pending booking that day will be declined, and its author notified.|[2,*] The :count pending bookings that day will be declined, and their authors notified.',
        'block_submit' => 'Make unavailable',
        'block' => 'Make :date unavailable',
        'blocked' => 'Day made unavailable.',
        'unblock' => 'Make :date available',
        'unblocked' => 'Day available again.',
        'block_accepted' => 'An accepted stay takes this day: it cannot be made unavailable.',
        'block_past' => 'This day has passed.',
        'empty_day' => 'No bookings on this day.',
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
    // Annulée par l'équipe : dans le fil, où Stay signe déjà, puis en e-mail et SMS (décision 2026-12-26-stay-ne-se-nomme-pas-dans-le-fil).
    'cancelled_by_team' => ['thread' => 'is cancelled', 'alert' => 'was cancelled by the :app team'],
    // Annulée par l'équipe, le compte d'un des deux étant fermé (contrat 2026-12-21-mesures-d-un-signalement).
    'team_cancelled' => [
        'subject' => 'Booking cancelled by the Stay team',
        'text' => "This booking :cancelled: :name's account has been closed. We are sorry for the inconvenience.",
    ],
    // Un membre a supprimé son compte (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
    'account_deleted' => [
        'subject' => 'The booking “:offer” is cancelled',
        'guest' => 'Your :request “:offer” is cancelled: :name has deleted their account. We are sorry for the inconvenience.',
        'guest_accepted' => 'Do not pay anything. Your :request “:offer” is cancelled: :name has deleted their account. We are sorry for the inconvenience. Payments are made between members: :app cannot refund them.',
        'host' => ':name\'s :request for “:offer” is cancelled: this member has deleted their account. Your dates are free again.',
    ],
    // Un membre suspendu : l'autre est prévenu, sans un mot sur la suspension (contrat 2026-12-22-suspension-et-reservations).
    'team_unavailable' => [
        'guest' => 'Your :request “:offer” :cancelled: the advertiser is no longer available. We are sorry for the inconvenience.',
        'guest_accepted' => 'Do not pay anything. Your :request “:offer” :cancelled: the advertiser is no longer available. We are sorry for the inconvenience. Payments are made between members: :app cannot refund them.',
        'host' => ':name\'s :request for “:offer” :cancelled: the guest is no longer available. Your dates are free again.',
    ],
    // L'annonce désactivée par l'équipe (contrat 2026-12-25-reservations-d-une-annonce-desactivee).
    'team_offer_removed' => [
        'guest' => 'Your :request “:offer” :cancelled: the listing is no longer available. We are sorry for the inconvenience.',
        'guest_accepted' => 'Do not pay anything. Your :request “:offer” :cancelled: the listing is no longer available. We are sorry for the inconvenience. Payments are made between members: :app cannot refund them.',
    ],
    // Le même fil, lu par le membre dont parle Stay : la raison d'une annulation, ou l'étape.
    'about_you' => [
        'offer_deactivated' => ':name\'s :request is cancelled: your listing is deactivated.',
        'account_suspended' => 'This booking is cancelled: your account was suspended.',
        'account_closed' => 'This booking is cancelled: your account was closed.',
        'account_deleted' => 'This booking is cancelled: you deleted your account.',
        'team_unreachable' => 'We told :name that you could no longer be reached in the app. This booking is not cancelled.',
        'team_reachable' => 'We told :name that you can be reached in the app again. The booking continues as normal.',
    ],
    'team_unreachable' => [
        'subject' => 'About your booking “:offer”',
        'guest' => ':name can no longer be reached in the app. Your booking “:offer” is not cancelled. Their phone number is on the booking page.',
        'host' => ':name can no longer be reached in the app. Their booking for “:offer” is not cancelled. Their phone number is on the booking page.',
    ],
    'team_reachable' => ':name can be reached in the app again. The booking “:offer” continues as normal.',
    // Un séjour qui n'a pas eu lieu, sa contestation et la décision de l'équipe (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
    'no_stay' => [
        // Sur la page, en rouge avant les blocs : à celui qui est mis en cause, puis à celui qui l'a dit.
        'told' => [
            'other' => ['guest_absent' => 'The advertiser says you did not come', 'no_access' => 'The guest says they could not stay'],
            'mine' => ['guest_absent' => 'You said the guest did not come', 'no_access' => 'You said you could not stay'],
        ],
        'buttons' => [
            'host' => 'The guest did not come',
            'guest' => 'I could not stay',
        ],
        'message_placeholder' => 'Explain what happened…',
        'warning' => 'You cannot undo this. The remaining nights become free, no review will be possible, and the other member can contest it with the :app team.',
        'report_hint' => 'If the home does not match the listing, you can also report the listing.',
        'done' => 'Saved. The other member has been told.',
        'not_declarable' => 'This can only be said from the day of arrival until two days later, and no later than the day of departure.',
        'contest' => 'Contest',
        'contest_placeholder' => 'Explain why this is wrong…',
        'contest_note' => 'The :app team will read your message and decide. Until then, nothing changes. You can only contest once.',
        'contest_done' => 'Sent to the team. They will answer you.',
        'not_contestable' => 'This booking cannot be contested, or can no longer be.',
        'already_decided' => 'This has already been decided.',
        'rebooked' => 'Some nights of this stay have been booked again: it can be restored after its planned end, on :date.',
        'steps' => [
            'guest_absent' => 'The guest did not come',
            'no_access' => 'The guest could not stay',
            'no_stay_contested' => 'Contest sent',
            'no_stay_confirmed' => 'Absence confirmed',
            'no_stay_restored' => 'Booking restored',
        ],
        'states' => [
            'contestable' => 'If this is wrong, contest it until :date. If it is not contested, this absence may be counted and shown to other members.',
            'contested' => 'Contested: the :app team is reviewing it.',
            'confirmed' => 'Confirmed by the :app team.',
        ],
        'contested' => [
            'subject' => 'Stay at “:offer”: contested',
            'text' => ':name contests what you said about the stay at “:offer”. The :app team is reviewing it. You can reply in the booking conversation.',
        ],
        'decided' => [
            'subject' => 'Stay at “:offer”: the team\'s decision',
            'confirmed' => 'The :app team confirms that the stay at “:offer” did not take place. The booking stays cancelled, with no review possible. This absence may be counted and shown to other members. This decision is final.',
            'restored' => 'The :app team restored the booking for the stay at “:offer”: it is accepted again. This decision is final.',
            'restored_over' => 'The :app team restored the stay at “:offer”: it is completed, and reviews are open until :deadline. This decision is final.',
        ],
        'decisions' => [
            'confirmed' => 'Confirmed: the stay did not take place',
            'restored' => 'Restored',
        ],
        'admin' => [
            'section' => 'Contested stay',
            'contested_at' => 'Contested on',
            'contested_by' => 'Contested by',
            'message' => 'Message',
            'decision' => 'Decision',
            'pending' => 'To handle',
            'decided' => 'Handled',
            'decided_at' => 'Decided on',
            'decided_by' => 'Decided by',
            'note' => 'Note from the team',
            'filter' => 'Contested',
            'badge' => 'Contests to handle',
            'confirm' => 'Confirm',
            'restore' => 'Restore',
            'confirm_help' => 'The stay did not take place: the booking stays cancelled. Both members are told. It may be counted among the absences other members read. This is final.',
            'restore_help' => 'The booking becomes accepted again, or completed if its end has passed, and both members can leave a review. They are told. This is final.',
            'note_help' => 'Optional, sent to both members.',
            'done' => 'Decision saved. Both members have been told.',
        ],
    ],
    // Une visite qui n'a pas eu lieu : seulement ce qui diffère de `no_stay` (décision 2026-12-26-visite-qui-n-a-pas-eu-lieu).
    'no_visit' => [
        'told' => ['other' => ['no_access' => 'The guest says they could not visit'], 'mine' => ['no_access' => 'You said you could not visit']],
        'buttons' => ['guest' => 'I could not visit'],
        'warning' => 'You cannot undo this. The visit will be cancelled, and the other member can contest it with the :app team.',
        'report_hint' => 'If the property does not match the listing, you can also report the listing.',
        'not_declarable' => 'This can only be said from the day of the visit until two days later.',
        'steps' => [
            'no_access' => 'The guest could not visit',
        ],
        'contested' => [
            'subject' => 'Visit to “:offer”: contested',
            'text' => ':name contests what you said about the visit to “:offer”. The :app team is reviewing it. You can reply in the booking conversation.',
        ],
        'decided' => [
            'subject' => 'Visit to “:offer”: the team\'s decision',
            'confirmed' => 'The :app team confirms that the visit to “:offer” did not take place. The booking stays cancelled. This absence may be counted and shown to other members. This decision is final.',
            'restored' => 'The :app team restored the visit to “:offer”: it is accepted again. This decision is final.',
            'restored_over' => 'The :app team restored the visit to “:offer”: it is completed. This decision is final.',
        ],
        'decisions' => ['confirmed' => 'Confirmed: the visit did not take place'],
        'admin' => [
            'section' => 'Contested visit',
            'confirm_help' => 'The visit did not take place: the booking stays cancelled. Both members are told. It may be counted among the absences other members read. This is final.',
            'restore_help' => 'The visit becomes accepted again, or completed if its day has passed. Both members are told. This is final.',
        ],
    ],
    // Les absences établies d'un membre, lues par l'autre avant de réserver ou de répondre (contrat 2026-12-26-absences-visibles).
    'missed' => [
        'block' => 'Missed bookings',
        'host' => ['stay' => 'This advertiser did not honour :count stays.', 'visit' => 'This advertiser was absent from :count visits.'],
        'guest' => ['stay' => 'This guest did not honour :count stays.', 'visit' => 'This guest was absent from :count visits.'],
        'profile' => ['stay' => 'Stays not honoured', 'visit' => 'Absent from visits'],
    ],
    'other_offers' => 'See other listings',
    // La consigne de paiement, au client.
    'payment' => ['label' => 'Payment', 'guest' => 'Do not pay anything before you are there in person.', 'form' => 'Do not pay anything before you are there in person. Any payment between members is at your own risk and does not bind :app.', 'host' => 'Do not ask for any payment before arrival. Any payment between members is at your own risk and does not bind :app.'],
    'conversation_step' => [
        'team_unreachable' => 'Message from the team',
        'team_reachable' => 'Message from the team',
        'reminder' => 'It’s tomorrow',
        'team_cancelled' => 'Cancelled by the team',
        'account_deleted' => 'Cancelled: account deleted',
    ],
    // Une demande sans conversation, sur sa page (décision 2026-12-08-conversations-nettoyage).
    'summary' => [
        'subtitle' => 'No messages in this booking.',
    ],
    // La page d'une demande (décision 2026-12-07-page-demande).
    // Le reçu d'une réservation (décision 2026-12-10-calendrier-et-recu).
    'receipt' => [
        'title' => 'Booking receipt',
        'reference' => 'Booking no. :reference',
        'issued' => 'issued on :date',
        'when' => 'Dates',
        'status' => 'Status',
        'guests' => 'Guests',
        'print' => 'Print',
    ],
    'space' => [
        // La référence de la réservation (décision 2026-12-12-reference-page-et-mails).
        'reference' => 'Reference',
        'discussion' => 'Discussion',
        'dates' => 'Dates',
        'price' => 'Price',
        'host' => 'Advertiser',
        'view_offer' => 'View the offer',
        'open' => 'View the booking',
        // L'avis de l'autre partie sur la page d'une demande (décision 2026-12-08-avis-de-l-autre-partie).
        'arrival' => 'Arrival',
        // Le calendrier et le reçu (décision 2026-12-10-calendrier-et-recu).
        'add_to_calendar' => 'Add to calendar',
        'receipt' => 'Receipt',
        'member_review' => "Guest's review",
        'host_review' => "Advertiser's review",
        // Celui de l'autre, à l'aveugle (décision 2026-12-08-avis-a-l-aveugle).
        'review_hidden' => 'Already given: it will show once you have given yours.',
        'review_hidden_until' => 'Already given: it will show after :date.',
    ],
];
