<?php

// Subscriptions (decision 2026-12-03-abonnements).
return [
    'navigation_group' => 'Payments',
    'label' => 'Subscription',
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
        'days' => 'Duration',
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
    'days' => '{1} :count day|[2,*] :count days',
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
        'open' => 'View',
        'requested' => [
            'title' => 'Extension to pay',
            'body' => 'To extend « :title » by :days days, pay :amount with the reference :reference in the payment note. The display will be extended as soon as the payment is received.',
        ],
        'validated' => [
            'title' => 'Extension validated',
            'body' => 'Payment received: « :title » is displayed until :date.',
        ],
        'refused' => [
            'title' => 'Extension refused',
            'body' => 'The payment for extending « :title » (reference :reference) was not validated: :reason',
        ],
    ],
    // « Prolonger » sur la carte d'une offre ou d'un partenaire, et son message.
    'extend' => 'Extend',
    'extended' => 'Display extended until :date.',
    'requested' => 'Extension request sent: :amount to pay. The reference and instructions are in your notifications.',
    'pending_detail' => 'Extension awaiting payment · :reference',
];
