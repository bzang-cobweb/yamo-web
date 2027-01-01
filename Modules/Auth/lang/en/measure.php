<?php

// Measures taken on a member and their threads (contract 2026-12-21-mesures-d-un-signalement).
return [
    // « Concerne » de Messages (décision 2026-12-25-filtre-messages-equipe).
    'about' => ':app team',
    'kinds' => [
        'warning' => 'Warning',
        'offer_deactivated' => 'Listing deactivated',
        'offer_deleted' => 'Listing deleted',
        'review_removed' => 'Review removed',
        'reply_removed' => 'Reply removed',
        'suspended' => 'Account suspended',
        'closed' => 'Account closed',
    ],
    'status' => [
        'offer_deactivated' => 'Deactivated',
        'offer_deactivated_ended' => 'Reactivated',
        'offer_deleted' => 'Deleted',
        'offer_deleted_ended' => 'Restored',
        'review_removed' => 'Removed',
        'review_removed_ended' => 'Put back',
        'reply_removed' => 'Removed',
        'reply_removed_ended' => 'Put back',
        'suspended' => 'Suspended',
        'suspended_ended' => 'Reactivated',
        'closed' => 'Closed',
        'closed_ended' => 'Restored',
    ],
    'rules' => [
        'behavior' => 'On Stay, every member is treated with respect: no insults, threats, harassment or discrimination.',
        'fraud' => 'On Stay, nobody ever asks for a payment, deposit or document beyond what was agreed, to pay anything before being there in person, or to leave the app to get around its rules.',
        'inappropriate' => 'Photos, texts and messages posted on Stay must remain decent and respectful, with no shocking, violent or illegal content.',
        'false_info' => 'A listing must be truthful: price, address, features and photos must match what is offered.',
        'other' => 'Every member agrees to follow the Stay terms of use.',
    ],
    'issued' => [
        // De l'équipe d'elle-même, sans signalement (contrat 2026-12-21-mesures-sans-signalement).
        'warning_direct' => "Your account breaks our rules: “:reason”.\n\n:rule\n\nIf this happens again, your account may be suspended or closed.",
        'offer_deactivated_direct' => "Your listing “:title” breaks our rules: “:reason”.\n\n:rule\n\nIt is deactivated: it is no longer visible or bookable. You can edit it; only the team can put it back online. Reply here once it is fixed, or to explain yourself.",
        // Supprimée par l'équipe, sans règle citée (contrat 2026-12-24-annonce-supprimee-ou-restauree-par-l-equipe).
        'offer_deleted_without_report' => "Your listing “:title” has been deleted. It is no longer visible or bookable.\n\nIf you have any questions, reply here.",
        'suspended_direct' => "Your account was suspended for breaching our rules: “:reason”.\n\n:rule\n\nWhile suspended, your profile and listings are no longer visible.",
        'closed_direct' => "The Stay team closed your account for breaching our rules: “:reason”.\n\n:rule\n\nYour listings are no longer online and your upcoming bookings have been cancelled. You can no longer sign in or create a new account.\n\nIf you think this is a mistake, write to us at :contact within 30 days.",
        'warning' => "Your account was reported and breaks our rules: “:reason”.\n\n:rule\n\nIf this happens again, your account may be suspended or closed.",
        // Depuis le signalement d'une annonce : laquelle.
        'warning_offer' => "Your listing “:title” was reported and breaks our rules: “:reason”.\n\n:rule\n\nIt stays online: please correct it. If this happens again, it may be deactivated. Reply here once it is corrected, or to explain.",
        'offer_deactivated' => "Your listing “:title” was reported and breaks our rules: “:reason”.\n\n:rule\n\nIt is deactivated: it is no longer visible or bookable. You can edit it; only the team can put it back online. Reply here once it is fixed, or to explain yourself.",
        'suspended' => "Your account was suspended for breaching our rules: “:reason”.\n\n:rule\n\nWhile suspended, your profile and listings are no longer visible.",
        'suspended_without_report' => "Your account was suspended for breaching our rules.\n\nWhile suspended, your profile and listings are no longer visible.",
        'closed' => "After reviewing a report, the Stay team closed your account for breaching our rules: “:reason”.\n\n:rule\n\nYour listings are no longer online and your upcoming bookings have been cancelled. You can no longer sign in or create a new account.\n\nIf you think this is a mistake, write to us at :contact within 30 days.",
        'closed_without_report' => "The Stay team closed your account for breaching our rules.\n\nYour listings are no longer online and your upcoming bookings have been cancelled. You can no longer sign in or create a new account.\n\nIf you think this is a mistake, write to us at :contact within 30 days.",
    ],
    // À la fin du message d'une annonce désactivée qui est dans un pack (décision 2026-12-22-statut-sans-effet-sur-les-packs).
    'pack_kept' => 'It keeps its place in your pack; you can remove it from there to add another listing.',
    // À la fin du message d'une annonce désactivée qui a des réservations (contrat 2026-12-25-reservations-d-une-annonce-desactivee).
    'offer_bookings' => [
        'kept' => 'Its current bookings are maintained.',
        'cancelled' => '{1} Its booking that has not started is cancelled, and the guest informed.|[2,*] Its :count bookings that have not started are cancelled, and the guests informed.',
        'started' => '{1} One booking under way or planned for today is maintained.|[2,*] :count bookings under way or planned for today are maintained.',
    ],
    // À la fin du message d'une annonce supprimée qui était mise en avant.
    'promotion_lost' => 'Its promotion, paid until :date, is lost.',
    'promotion_lost_paused' => 'Its promotion, paused while your account is suspended, is lost.',
    'ended' => [
        'review_removed' => ['label' => 'Review put back', 'text' => 'Your review of :about counts again, just as you wrote it.'],
        'reply_removed' => ['label' => 'Reply put back', 'text' => 'Your reply to the review of :about is visible again, just as you wrote it.'],
        'offer_deactivated' => ['label' => 'Listing reactivated', 'published' => 'Your listing “:title” is online again.', 'draft' => 'Your listing “:title” has been reactivated. It is a draft: check it, then publish it.', 'archived' => 'Your listing “:title” has been reactivated. It is archived, as before.'],
        // Restaurée par l'équipe : son nouveau statut.
        'offer_deleted' => ['label' => 'Listing restored', 'draft' => 'Your listing “:title” has been restored. It is a draft: check it, then publish it.', 'archived' => 'Your listing “:title” has been restored. It is archived.', 'deactivated' => 'Your listing “:title” has been restored. It remains deactivated by the team.'],
        'suspended' => ['label' => 'Account reactivated', 'text' => 'Your account is active again. Please follow the Stay rules.', 'text_packs' => 'Your account is active again. :packs Please follow the Stay rules.', 'packs' => '{1} Your pack resumes where it stopped.|[2,*] Your packs resume where they stopped.'],
        'closed' => ['label' => 'Account restored by the team', 'text' => 'Your account was restored.', 'alert' => 'Your account was restored by the Stay team.'],
    ],
    'suspended' => [
        'subject' => 'Your Stay account is suspended',
        'alert' => 'Your Stay account is suspended while the team reviews a breach of our rules. For any question, write to us at :contact.',
        // Ce que deviennent ses réservations (contrat 2026-12-22-suspension-et-packs).
        'cancelled' => 'Your bookings that have not started are cancelled.',
        'kept' => 'A stay already under way continues: the other member has your phone number.',
        'kept_visits' => "{1} Today's visit goes ahead: the other member has your phone number.|[2,*] Today's visits go ahead: the other members have your phone number.",
    ],
    'closed' => [
        'subject' => 'Your Stay account has been closed',
    ],
    'subjects' => [
        'warning' => 'Warning from the Stay team',
        'warning_offer' => 'Warning about your listing “:title”',
        'offer_deactivated' => 'Your listing “:title” has been deactivated',
        'offer_deleted' => 'Your listing “:title” has been deleted',
        'suspended' => 'Your Stay account is suspended',
        'closed' => 'Your Stay account has been closed',
    ],
    'thread' => [
        'team_message' => 'Message from the team',
        'message' => 'Message',
        'write' => 'Write',
        'write_title' => 'Write to the team',
        'placeholder' => 'An explanation, a correction…',
        'send' => 'Send',
        'sent' => 'Message sent to the team.',
        'list' => 'Reported member',
        'reply_help' => 'Sent to the reported member, signed “Stay”. Never say who reported them.',
    ],
    'notify' => [
        'greeting' => 'Hello :name,',
        'see_messages' => 'Find the details in the app, Messages tab.',
        'open_app' => 'Find it in the app, Messages tab.',
        'salutation' => 'The :app team',
        'sms' => ':app — :subject: :text',
    ],
    // La fiche d'un membre au back-office.
    'admin' => [
        'rule' => 'Broken rule',
        'rule_help' => 'Reminded to the member in their thread.',
        'rule_optional_help' => 'Optional: reminded to the member in their thread; without it, “for breaching our rules”.',
        'warn' => 'Warn',
        'warned' => 'Warning sent.',
        'deactivate' => 'Deactivate',
        'deactivated' => 'Listing deactivated.',
        'bookings' => 'Its bookings',
        'bookings_keep' => 'Keep them',
        'bookings_cancel' => 'Cancel those that have not started',
        'bookings_cancel_help' => 'For fraud or dangerous accommodation. The guests are informed; a cancelled booking does not come back.',
        'bookings_accepted' => ':count accepted, not started',
        'bookings_pending' => ':count pending',
        'bookings_started' => '{1} :count booking under way or planned for today is kept.|[2,*] :count bookings under way or planned for today are kept.',
        // La fenêtre « Réactiver » : le statut qu'elle retrouve.
        'reactivate_as' => [
            'published' => 'It will be published again, and the owner notified.',
            'draft' => 'It will return as a draft: the owner, once notified, can publish it.',
            'archived' => 'It will be archived again, as before it was deactivated, and the owner notified.',
        ],
        'cancel_bookings' => 'Cancel its bookings',
        // Fermer la confirmation : « Annuler » se confondrait avec l'annulation elle-même.
        'cancel_bookings_back' => 'Back',
        'cancel_bookings_confirm' => 'Those that have not started will be cancelled and the guests informed. A cancelled booking does not come back.',
        'bookings_cancelled' => '{0} No booking to cancel.|{1} One booking cancelled.|[2,*] :count bookings cancelled.',
        'tab' => 'Measures',
        'warnings' => 'Warnings',
        'closed_at' => 'Closed by the team on',
    ],
    // Le fil d'un avis retiré (contrat 2026-12-25-moderation-et-delai-des-avis) ; `:about` : « Studio meublé », ou le client noté.
    'review' => [
        'subject' => 'Your review of :about has been removed',
        // L'e-mail et le SMS, sous leur sujet.
        'alert' => "Reason: :reason.\n\n:rule\n\nIt is no longer visible and no longer counts in the ratings. You cannot leave another one for this stay.\n\nIf you think this is a mistake, reply to us in the app, Messages tab.",
        'removed' => "Your review of :about has been removed: “:reason”.\n\n:rule\n\nIt is no longer visible and no longer counts in the ratings. You cannot leave another one for this stay.",
        'note' => 'Message from the team: :note',
        'contest' => 'If you think this is a mistake, reply here.',
        'rules' => [
            'behavior' => 'A review stays respectful: no insults, threats or discrimination.',
            'fraud' => 'A review is not a way to deceive or to obtain money or an advantage.',
            'inappropriate' => 'A review contains nothing shocking or illegal, and no private information about another person.',
            'false_info' => 'A review describes your own experience, without invented facts.',
            'other' => "Every member agrees to follow Stay's rules of use.",
        ],
    ],
    // Le fil d'une réponse à un avis, retirée (contrat 2026-12-29-repondre-publiquement-a-un-avis) ; `:about` : « Studio meublé ».
    'reply' => [
        'subject' => 'Your reply to the review of :about has been removed',
        'alert' => "Reason: :reason.\n\n:rule\n\nIt is no longer visible below the review. You cannot publish another one for this review.\n\nIf you think this is a mistake, reply to us in the app, Messages tab.",
        'removed' => "Your reply to the review of :about has been removed: “:reason”.\n\n:rule\n\nIt is no longer visible below the review. You cannot publish another one for this review.",
        'note' => 'Message from the team: :note',
        'contest' => 'If you think this is a mistake, reply here.',
        'rules' => [
            'behavior' => 'A reply stays respectful: no insults, threats or discrimination.',
            'fraud' => 'A reply is not a way to deceive or to obtain money or an advantage.',
            'inappropriate' => 'A reply contains nothing shocking or illegal, and no private information about the guest.',
            'false_info' => 'A reply tells the facts as they happened, without inventing anything.',
            'other' => 'Every member agrees to follow Stay\'s rules of use.',
        ],
    ],
    'confirm_deletion' => 'The account will be closed and its upcoming bookings cancelled.',
    'deactivated_offers' => 'Listings deactivated by the team',
    'deleted_offers' => 'Listings deleted by the team',
    'removed_reviews' => 'Reviews removed by the team',
    'removed_replies' => 'Replies to a review removed by the team',
    // Hors séjours rétablis par l'équipe (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
    'no_shows' => 'Stays and visits they did not come to',
    'no_accesses' => 'Guests who could not stay at their home, or visit it',
    'no_stay_count' => ['stays' => 'Stays: :total (shown to members: :shown)', 'visits' => 'Visits: :total (shown to members: :shown)', 'nothing' => 'nothing'],
    'reactivate' => 'Reactivate',
    'reactivated' => 'Listing reactivated.',
    'identifier_blocked' => 'This identifier cannot be used. For any question, write to us at :contact.',
    'closed_login' => 'This account was closed by the team. For any question, write to us at :contact.',
];
