<?php

// Textes de l'app autour des conversations (dates, coches, « Toi »…), servis par GET /api/v1/messages
// (App\Support\MobileMessages) ; l'onglet « Notifications » est retiré (décision 2026-12-09-sans-notifications-execution).

return [
    'tabs' => [
        'notifications' => 'Benachrichtigungen',
    ],
    'notifications' => [
        'title' => 'Benachrichtigungen',
        // La page des notifications ouverte depuis une carte de « Mes logements » (décision 2026-11-21-demandes-depuis-logements).
        'requests' => 'Buchungen',
        // La page d'une notification et son bouton, à défaut du libellé servi.
        'detail' => 'Benachrichtigung',
        // Le suivi d'une demande, sur la page d'une notification (décision 2026-11-20-suivi-demande).
        'history' => 'Verlauf der Buchung',
        // Le lecteur, dans le suivi d'une demande (décision 2026-11-20-suivi-conversation).
        'you' => 'Du',
        // Près de la date d'une étape modifiée (décision 2026-11-21-etape-modifiee-date).
        'edited' => 'Bearbeitet',
        'actions' => 'Aktionen',
        // Ce qu'est devenue sa notification (décision 2026-11-20-coches-lecture).
        'delivery' => ['sent' => 'Gesendet', 'delivered' => 'Zugestellt', 'read' => 'Gelesen'],
        'open' => 'Öffnen',
        'markAllRead' => 'Alle als gelesen markieren',
        'empty' => 'Noch keine Benachrichtigungen.',
        // Recherche et filtres de la liste (décision 2026-11-20-filtres-notifications).
        'search' => 'Suchen…',
        'noResults' => 'Keine Benachrichtigung entspricht dieser Suche.',
        'unread' => 'Ungelesen',
        'unreadCount' => 'Ungelesene Benachrichtigungen: :count',
        'justNow' => 'gerade eben',
        'minutesAgo' => 'vor :count Min.',
        'hoursAgo' => 'vor :count Std.',
        'yesterday' => 'gestern',
        // « hier à 10:30 » (décision 2026-11-22-date-carte-heure).
        'yesterdayAt' => 'gestern um :time',
        'daysAgo' => 'vor :count Tagen',
    ],
];
