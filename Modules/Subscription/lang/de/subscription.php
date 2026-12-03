<?php

// Abonnements (Entscheidung 2026-12-03-abonnements).
return [
    'navigation_group' => 'Zahlungen',
    'label' => 'Abonnement',
    'plural' => 'Abonnements',
    'free' => 'Kostenlos',
    'status' => [
        'pending' => 'Zahlung ausstehend',
        'validated' => 'Bestätigt',
        'refused' => 'Abgelehnt',
    ],
    'methods' => [
        'orange_money' => 'Orange Money',
        'mtn_momo' => 'MTN MoMo',
        'bank_transfer' => 'Banküberweisung',
        'cash' => 'Bargeld',
        'other' => 'Andere',
    ],
    'fields' => [
        'reference' => 'Referenz',
        'subscribable' => 'Für',
        'type' => 'Typ',
        'user' => 'Angefragt von',
        'status' => 'Status',
        'days' => 'Dauer',
        'amount' => 'Betrag',
        'payment_method' => 'Zahlungsmittel',
        'payment_reference' => 'Transaktionsreferenz',
        'period' => 'Erhaltener Zeitraum',
        'processed_by' => 'Bearbeitet von',
        'processed_at' => 'Bearbeitet am',
        'refusal_reason' => 'Ablehnungsgrund',
        'created_at' => 'Angefragt am',
    ],
    'types' => [
        'offer' => 'Angebot',
        'partner' => 'Partner',
    ],
    'days' => '{1} :count Tag|[2,*] :count Tage',
    'actions' => [
        'validate' => 'Zahlung bestätigen',
        'validate_confirm' => 'Ist die Zahlung eingegangen? Die Anzeige wird verlängert und der Eigentümer benachrichtigt.',
        'validated' => 'Zahlung bestätigt, Anzeige verlängert.',
        'refuse' => 'Ablehnen',
        'refused' => 'Abonnement abgelehnt, der Eigentümer wurde benachrichtigt.',
    ],
    'help' => [
        'payment_reference' => 'Die Nummer der Mobile-Money-Transaktion oder Überweisung, um sie später wiederzufinden.',
        'refusal_reason' => 'Wird dem Eigentümer gesendet: zum Beispiel « Keine Zahlung mit dieser Referenz erhalten ».',
    ],
    'notify' => [
        'greeting' => 'Hallo :name,',
        'salutation' => 'Das :app-Team',
        'open' => 'Ansehen',
        'requested' => [
            'title' => 'Verlängerung zu bezahlen',
            'body' => 'Um « :title » um :days Tage zu verlängern, zahlen Sie :amount mit der Referenz :reference im Verwendungszweck. Die Anzeige wird nach Zahlungseingang verlängert.',
        ],
        'validated' => [
            'title' => 'Verlängerung bestätigt',
            'body' => 'Zahlung erhalten: « :title » wird bis zum :date angezeigt.',
        ],
        'refused' => [
            'title' => 'Verlängerung abgelehnt',
            'body' => 'Die Zahlung für die Verlängerung von « :title » (Referenz :reference) wurde nicht bestätigt: :reason',
        ],
    ],
    // « Prolonger » sur la carte d'une offre ou d'un partenaire, et son message.
    'extend' => 'Verlängern',
    'extended' => 'Anzeige verlängert bis :date.',
    'requested' => 'Verlängerungsanfrage gesendet: :amount zu zahlen. Referenz und Anweisungen finden Sie in Ihren Benachrichtigungen.',
    'pending_detail' => 'Verlängerung wartet auf Zahlung · :reference',
];
