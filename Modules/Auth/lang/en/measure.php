<?php

// Measures taken on a member and their threads (contract 2026-12-21-mesures-d-un-signalement).
return [
    'kinds' => [
        'warning' => 'Warning',
        'offer_deactivated' => 'Listing deactivated',
        'suspended' => 'Account suspended',
        'closed' => 'Account closed',
    ],
    'status' => [
        'offer_deactivated' => 'Deactivated',
        'offer_deactivated_ended' => 'Reactivated',
        'suspended' => 'Suspended',
        'suspended_ended' => 'Reactivated',
        'closed' => 'Closed',
        'closed_ended' => 'Restored',
    ],
    'rules' => [
        'behavior' => 'On Stay, every member is treated with respect: no insults, threats, harassment or discrimination.',
        'fraud' => 'On Stay, nobody ever asks for a payment, deposit or document beyond what was agreed, or to leave the app to get around its rules.',
        'inappropriate' => 'Photos, texts and messages posted on Stay must remain decent and respectful, with no shocking, violent or illegal content.',
        'false_info' => 'A listing must be truthful: price, address, features and photos must match the property offered.',
        'other' => 'Every member agrees to follow the Stay terms of use.',
    ],
    'issued' => [
        'warning' => "Your account was reported to the Stay team, which found a breach of our rules: “:reason”.\n\n:rule\n\nIf this happens again, your account may be suspended or closed.",
        'offer_deactivated' => "Your listing “:title” was reported to the Stay team, which found a breach of our rules: “:reason”.\n\n:rule\n\nIt is deactivated: it is no longer visible or bookable. You can edit it; only the team can put it back online. Reply here once it is fixed, or to explain yourself.",
        'suspended' => "Your account was suspended by the Stay team for breaching our rules: “:reason”.\n\n:rule\n\nWhile suspended, your profile and listings are no longer visible.",
        'suspended_without_report' => "Your account was suspended by the Stay team for breaching our rules.\n\nWhile suspended, your profile and listings are no longer visible.",
        'closed' => "After reviewing a report, the Stay team closed your account for breaching our rules: “:reason”.\n\n:rule\n\nYour listings are no longer online and your upcoming bookings have been cancelled. You can no longer sign in or create a new account.\n\nIf you think this is a mistake, write to us at :contact within 30 days.",
        'closed_without_report' => "The Stay team closed your account for breaching our rules.\n\nYour listings are no longer online and your upcoming bookings have been cancelled. You can no longer sign in or create a new account.\n\nIf you think this is a mistake, write to us at :contact within 30 days.",
    ],
    'default_message' => [
        'warning' => 'Please follow these rules from now on. You can reply here if you wish to explain yourself.',
        'offer_deactivated' => 'Fix your listing, then write to us here: we will check it.',
    ],
    'ended' => [
        'offer_deactivated' => ['label' => 'Listing reactivated', 'text' => 'Your listing “:title” is online again.'],
        'suspended' => ['label' => 'Account reactivated', 'text' => 'Your account is active again. Please follow the Stay rules.'],
        'closed' => ['label' => 'Account restored by the team', 'text' => 'Your account was restored by the Stay team.'],
    ],
    'suspended' => [
        'subject' => 'Your Stay account is suspended',
        'alert' => 'Your Stay account is suspended while the team reviews a breach of our rules. For any question, write to us at :contact.',
    ],
    'closed' => [
        'subject' => 'Your Stay account has been closed',
    ],
    'subjects' => [
        'warning' => 'Warning from the Stay team',
        'offer_deactivated' => 'Your listing “:title” has been deactivated',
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
        'list' => 'Messages to the member',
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
        'tab' => 'Measures',
        'warnings' => 'Warnings',
        'closed_at' => 'Closed by the team on',
    ],
    'member_message' => 'Message to the member',
    'member_message_help' => 'Sent to the reported member after the reminder of the broken rule, signed “Stay”.',
    'confirm_deletion' => 'The account will be closed and its upcoming bookings cancelled.',
    'deactivated_offers' => 'Listings deactivated by the team',
    'reactivate' => 'Reactivate',
    'reactivated' => 'Listing reactivated.',
    'identifier_blocked' => 'This identifier cannot be used. For any question, write to us at :contact.',
    'closed_login' => 'This account was closed by the team. For any question, write to us at :contact.',
];
