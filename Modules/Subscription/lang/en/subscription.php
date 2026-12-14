<?php

// Subscriptions (decision 2026-12-03-abonnements).
return [
    'navigation_group' => 'Payments',
    'label' => 'Subscription',
    // Sur sa carte de « Messages », en attente de paiement (décision 2026-12-10-carte-abonnement-comme-fil).
    'card_pending' => 'Payment pending',
    'plural' => 'Subscriptions',
    'free' => 'Free',
    'status' => [
        'pending' => 'Awaiting payment',
        'validated' => 'Validated',
        'refused' => 'Refused',
    ],
    'methods' => [
        'orange_money' => 'Orange Money',
        'mtn_momo' => 'MTN MoMo',
        'bank_transfer' => 'Bank transfer',
        'cash' => 'Cash',
        'other' => 'Other',
    ],
    'fields' => [
        'reference' => 'Reference',
        'subscribable' => 'For',
        'type' => 'Type',
        'user' => 'Requested by',
        'status' => 'Status',
        'months' => 'Duration',
        'amount' => 'Amount',
        'payment_method' => 'Payment method',
        'payment_reference' => 'Transaction reference',
        'period' => 'Period obtained',
        'processed_by' => 'Processed by',
        'processed_at' => 'Processed on',
        'refusal_reason' => 'Refusal reason',
        'created_at' => 'Requested on',
    ],
    'types' => [
        'offer' => 'Offer',
        'partner' => 'Partner',
    ],
    'months' => '{1} :count month|[2,*] :count months',
    'choose' => 'Choose a subscription.',
    'actions' => [
        'validate' => 'Validate payment',
        'validate_confirm' => 'Has the payment been received? The display will be extended and the owner notified.',
        'validated' => 'Payment validated, display extended.',
        'refuse' => 'Refuse',
        'refused' => 'Subscription refused, the owner has been notified.',
    ],
    'help' => [
        'payment_reference' => 'The Mobile Money or bank transfer transaction number, to find it later.',
        'refusal_reason' => 'Sent to the owner: for example « No payment received with this reference ».',
    ],
    'notify' => [
        'greeting' => 'Hello :name,',
        'salutation' => 'The :app team',
        // L'abonnement, en tête du texte (décision 2026-12-04-notification-abonnement).
        // Une demande dans le fil : sa fin d'affichage d'alors.
        // Une étape validée du fil : sa fin d'affichage.
        'until' => 'until :date',
        'plan' => 'Subscription: :duration · :amount',
        'open' => 'View',
        'requested' => [
            'title' => 'Subscription request',
            'body' => 'To extend « :title » by :duration, pay :amount with the reference :reference in the payment note. The display will be extended as soon as the payment is received.',
        ],
        'validated' => [
            'title' => 'Subscription validated',
            'body' => 'Payment received: « :title » is displayed until :date.',
        ],
        'refused' => [
            'title' => 'Subscription refused',
            'body' => 'The payment for extending « :title » (reference :reference) was not validated: :reason',
        ],
    ],
    // « Prolonger » sur la carte d'une offre ou d'un partenaire, et son message.
    // La page de l'abonnement d'une offre ou d'un partenaire (décision 2026-12-04-page-abonnement).
    'history' => [
        'menu' => 'Subscription',
        'title' => 'Subscription',
        'empty' => 'No subscription yet: the free period runs, then « Extend » offers the subscriptions.',
        'detail' => 'Reference :reference · :date',
        'period' => 'From :from to :to',
        'pending' => 'To pay with the reference :reference as the payment reason. The display will be extended as soon as the payment is received.',
    ],
    // Les lignes d'« Info » d'une notification d'abonnement (décision 2026-12-04-info-reference-abonnement).
    'info' => [
        // Le menu ⋮ d'une conversation d'abonnement, et le titre de son panneau (décision 2026-12-09-info-paiement).
        'menu' => 'Payment info',
        'valid_until' => 'Valid until',
    ],
    // Les messages d'un abonnement (décision 2026-12-04-messages-abonnement).
    'message' => [
        'title' => 'Message',
        'write' => 'Write',
        'form_title' => 'Write to the team',
        'field' => 'Your message',
        'placeholder' => 'Your message to the team…',
        'about' => 'Reference :reference',
        'submit' => 'Send',
        'sent' => 'Message sent.',
        'subject' => 'Message about subscription :reference',
        'reply' => 'Reply',
        'list' => 'Messages',
        'none' => 'No messages.',
        'reply_field' => 'Your reply',
        'awaiting' => 'To answer',
        'awaiting_filter' => 'Unanswered messages',
        'replied' => 'Reply sent.',
    ],
    // Le compteur du menu « Abonnements » au back-office (décision 2026-12-04-messages-sans-reponse).
    'badge' => [
        'pending' => '{1} :count awaiting payment|[2,*] :count awaiting payment',
        'awaiting' => '{1} :count unanswered message|[2,*] :count unanswered messages',
    ],
    'extend' => 'Extend',
    'form' => [
        'field' => 'Subscription',
        'ended' => 'Not displayed for now.',
        // Jamais affiché, sans dates (décision 2026-12-05-formules-pas-encore-affiche).
        // Fini sans abonnement encore (décision 2026-12-05-pas-affiche-sans-abonnement).
        'not_subscribed' => 'Not displayed for now.',
        'never' => 'Not displayed yet.',
        'payment' => 'A paid subscription is paid outside the app: the reference and payment instructions arrive in your notifications, and the display is extended as soon as the payment is received.',
        'submit' => 'Choose this subscription',
        'sent' => 'Subscription chosen. If it is paid, the reference and payment instructions are in your notifications.',
    ],
    'plans' => [
        'label' => 'Subscription',
        'plural' => 'Subscriptions',
        'type' => 'For',
        'country' => 'Country',
        'months' => 'Duration (months)',
        'price' => 'Price',
        'active' => 'Offered',
        'help_price' => 'In the country currency. 0: free, extended at once.',
        'help_active' => 'Unchecked, it no longer appears in Pricing nor when choosing a subscription; running subscriptions and packs stay visible.',
        'starts_at' => 'Offered from',
        'expires_at' => 'Offered until',
        'help_period' => 'Offered from this date.',
        'help_expires_at' => 'Empty: no end, offered without limit. Outside the period, it no longer appears in Pricing nor when choosing a subscription; running subscriptions and packs stay visible.',
        'period' => 'Period',
        'period_between' => 'From :from to :until',
        'period_from' => 'From :date, no end',
        'period_until' => 'Until :date',
        // Décision 2026-12-13-formule-une-seule-fois.
        'once_per_target' => 'Once per offer or partner',
        'once_per_target_short' => 'Once only',
        'help_once_per_target' => 'When checked, an offer or partner that already had it no longer sees it among the subscriptions offered.',
        'unique' => 'A subscription of this duration and number of listings already exists for this type and country.',
    ],
    'user_plural' => 'Member subscriptions',
    'pack' => [
        'free_for' => '{1} Free trial for :count month|[2,*] Free trial for :count months',
        'per_item' => 'That is :price per listing',
        'items' => '{1} :count listing|[2,*] :count listings',
        'join' => '{1} Add to my 1-listing pack|[2,*] Add to my :count-listing pack',
        'places' => '{1} :count free place · until :date|[2,*] :count free places · until :date',
        'used' => '{1} Pack · :used of :count listing|[2,*] Pack · :used of :count listings',
        'max_items' => 'Number of listings',
        'help_max_items' => 'How many listings a subscription of this plan covers; 1 for a partner.',
        'members' => 'Listings in the pack',
    ],
    // La page « Tarifs » (décision 2026-12-04-page-tarifs).
    'pricing' => [
        // L'entrée du menu ⋮ de « Mes offres » et « Mes partenaires » (décision 2026-12-04-menu-abonnements).
        'menu' => 'Pricing',
        'from' => 'From :price per month',
        'per_month' => ':price per month',
        'trial_short' => 'Free trial',
        'saving' => '−:percent%',
        'trial' => '{1} Free trial for :count month|[2,*] Free trial for :count months',
        'title' => 'Pricing',
        'type' => 'For',
        'types' => [
            'offer' => 'Offers',
            'partner' => 'Partners',
        ],
        'empty' => 'No subscription offered for now.',
        'intro' => 'A paid and validated subscription to be displayed.',
    ],
];
