<?php

// Abonnements (Entscheidung 2026-12-03-abonnements).
return [
    'navigation_group' => 'Zahlungen',
    'label' => 'Abonnement',
    // Sur sa carte de « Messages », en attente de paiement (décision 2026-12-10-carte-abonnement-comme-fil).
    'card_pending' => 'Zahlung ausstehend',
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
        'months' => 'Dauer',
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
    'months' => '{1} :count Monat|[2,*] :count Monate',
    'choose' => 'Wählen Sie ein Abonnement.',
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
        // L'abonnement, en tête du texte (décision 2026-12-04-notification-abonnement).
        // Une demande dans le fil : sa fin d'affichage d'alors.
        // Une étape validée du fil : sa fin d'affichage.
        'until' => 'bis :date',
        'plan' => 'Abonnement: :duration · :amount',
        'open' => 'Ansehen',
        'requested' => [
            'title' => 'Abonnementanfrage',
            'body' => 'Um « :title » um :duration zu verlängern, zahlen Sie :amount mit der Referenz :reference im Verwendungszweck. Die Anzeige wird nach Zahlungseingang verlängert.',
        ],
        'validated' => [
            'title' => 'Abonnement bestätigt',
            'body' => 'Zahlung erhalten: « :title » wird bis zum :date angezeigt.',
        ],
        'refused' => [
            'title' => 'Abonnement abgelehnt',
            'body' => 'Die Zahlung für die Verlängerung von « :title » (Referenz :reference) wurde nicht bestätigt: :reason',
        ],
    ],
    // « Prolonger » sur la carte d'une offre ou d'un partenaire, et son message.
    // La page de l'abonnement d'une offre ou d'un partenaire (décision 2026-12-04-page-abonnement).
    'history' => [
        'menu' => 'Abonnement',
        'title' => 'Abonnement',
        'empty' => 'Noch kein Abonnement: Die kostenlose Zeit läuft, danach bietet « Verlängern » die Abonnements an.',
        'detail' => 'Referenz :reference · :date',
        'period' => 'Vom :from bis :to',
        'pending' => 'Mit der Referenz :reference als Verwendungszweck zu bezahlen. Die Anzeige wird verlängert, sobald die Zahlung eingegangen ist.',
    ],
    // Les lignes d'« Info » d'une notification d'abonnement (décision 2026-12-04-info-reference-abonnement).
    'info' => [
        // Le menu ⋮ d'une conversation d'abonnement, et le titre de son panneau (décision 2026-12-09-info-paiement).
        'menu' => 'Zahlungsinfo',
        'valid_until' => 'Gültig bis',
    ],
    // Les messages d'un abonnement (décision 2026-12-04-messages-abonnement).
    'message' => [
        'title' => 'Nachricht',
        'write' => 'Schreiben',
        'form_title' => 'An das Team schreiben',
        'field' => 'Ihre Nachricht',
        'placeholder' => 'Ihre Nachricht an das Team…',
        'about' => 'Referenz :reference',
        'submit' => 'Senden',
        'sent' => 'Nachricht gesendet.',
        'subject' => 'Nachricht zum Abonnement :reference',
        'reply' => 'Antworten',
        'list' => 'Nachrichten',
        'none' => 'Keine Nachrichten.',
        'reply_field' => 'Ihre Antwort',
        'awaiting' => 'Zu beantworten',
        'awaiting_filter' => 'Unbeantwortete Nachrichten',
        'replied' => 'Antwort gesendet.',
    ],
    // Le compteur du menu « Abonnements » au back-office (décision 2026-12-04-messages-sans-reponse).
    'badge' => [
        'pending' => '{1} :count wartet auf Zahlung|[2,*] :count warten auf Zahlung',
        'awaiting' => '{1} :count unbeantwortete Nachricht|[2,*] :count unbeantwortete Nachrichten',
    ],
    'extend' => 'Verlängern',
    'form' => [
        'field' => 'Abonnement',
        'ended' => 'Derzeit nicht angezeigt.',
        // Jamais affiché, sans dates (décision 2026-12-05-formules-pas-encore-affiche).
        // Fini sans abonnement encore (décision 2026-12-05-pas-affiche-sans-abonnement).
        'not_subscribed' => 'Derzeit nicht angezeigt.',
        'never' => 'Noch nicht angezeigt.',
        'payment' => 'Ein kostenpflichtiges Abonnement wird außerhalb der App bezahlt: Referenz und Zahlungsanweisungen kommen in Ihre Benachrichtigungen, die Anzeige wird nach Zahlungseingang verlängert.',
        'submit' => 'Dieses Abonnement wählen',
        'sent' => 'Abonnement gewählt. Ist es kostenpflichtig, finden Sie Referenz und Zahlungsanweisungen in Ihren Benachrichtigungen.',
    ],
    'plans' => [
        'label' => 'Abonnement',
        'plural' => 'Abonnements',
        'type' => 'Für',
        'country' => 'Land',
        'months' => 'Dauer (Monate)',
        'price' => 'Preis',
        'active' => 'Angeboten',
        'help_price' => 'In der Währung des Landes. 0: kostenlos, sofort verlängert.',
        'help_active' => 'Deaktiviert erscheint er weder unter Preise noch bei der Auswahl eines Abonnements; laufende Abonnements und Pakete bleiben sichtbar.',
        'starts_at' => 'Angeboten ab',
        'expires_at' => 'Angeboten bis',
        'help_period' => 'Ab diesem Datum angeboten.',
        'help_expires_at' => 'Leer: ohne Ende, unbegrenzt angeboten. Außerhalb des Zeitraums erscheint er weder unter Preise noch bei der Auswahl eines Abonnements; laufende Abonnements und Pakete bleiben sichtbar.',
        'period' => 'Zeitraum',
        'period_between' => 'Vom :from bis :until',
        'period_from' => 'Ab :date, ohne Ende',
        'period_until' => 'Bis :date',
        // Décision 2026-12-13-formule-une-seule-fois.
        'once_per_target' => 'Nur einmal pro Angebot oder Partner',
        'once_per_target_short' => 'Nur einmal',
        'help_once_per_target' => 'Aktiviert: Ein Angebot oder Partner, der es schon hatte, sieht es nicht mehr unter den angebotenen Abonnements.',
        'unique' => 'Für diesen Typ und dieses Land gibt es bereits ein Abonnement dieser Dauer und Anzahl Angebote.',
    ],
    'user_plural' => 'Abonnements der Mitglieder',
    'pack' => [
        'free_for' => '{1} Kostenlos testen für :count Monat|[2,*] Kostenlos testen für :count Monate',
        'per_item' => 'Also :price pro Angebot',
        'items' => '{1} :count Angebot|[2,*] :count Angebote',
        'join' => '{1} Zu meinem Paket mit 1 Angebot hinzufügen|[2,*] Zu meinem Paket mit :count Angeboten hinzufügen',
        'places' => '{1} :count freier Platz · bis :date|[2,*] :count freie Plätze · bis :date',
        'used' => '{1} Paket · :used von :count Angebot|[2,*] Paket · :used von :count Angeboten',
        'max_items' => 'Anzahl Angebote',
        'help_max_items' => 'Wie viele Angebote ein Abonnement dieses Tarifs abdeckt; 1 für einen Partner.',
        'members' => 'Angebote im Paket',
    ],
    // La page « Tarifs » (décision 2026-12-04-page-tarifs).
    'pricing' => [
        // L'entrée du menu ⋮ de « Mes offres » et « Mes partenaires » (décision 2026-12-04-menu-abonnements).
        'menu' => 'Preise',
        'from' => 'Ab :price pro Monat',
        'per_month' => ':price pro Monat',
        'trial_short' => 'Kostenlos testen',
        'saving' => '−:percent %',
        'trial' => '{1} Kostenlos testen für :count Monat|[2,*] Kostenlos testen für :count Monate',
        'title' => 'Preise',
        'type' => 'Für',
        'types' => [
            'offer' => 'Angebote',
            'partner' => 'Partner',
        ],
        'empty' => 'Derzeit wird kein Abonnement angeboten.',
        'intro' => 'Ein bezahltes und bestätigtes Abonnement, um angezeigt zu werden.',
    ],
];
