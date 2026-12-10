<?php

// Textes de l'app autour des conversations (dates, coches, « Toi »…), servis par GET /api/v1/messages
// (App\Support\MobileMessages) ; l'onglet « Notifications » est retiré (décision 2026-12-09-sans-notifications-execution).

return [
    'tabs' => [
        'notifications' => 'Notifications',
    ],
    'notifications' => [
        'title' => 'Notifications',
        // La page des notifications ouverte depuis une carte de « Mes logements » (décision 2026-11-21-demandes-depuis-logements).
        'requests' => 'Réservations',
        // La page d'une notification et son bouton, à défaut du libellé servi.
        'detail' => 'Notification',
        // Le suivi d'une demande, sur la page d'une notification (décision 2026-11-20-suivi-demande).
        'history' => 'Suivi de la réservation',
        // Le lecteur, dans le suivi d'une demande (décision 2026-11-20-suivi-conversation).
        'you' => 'Toi',
        // Près de la date d'une étape modifiée (décision 2026-11-21-etape-modifiee-date).
        'edited' => 'Modifié',
        // Ce que lit l'accessibilité sur le bouton du menu « ⋮ » de la page d'une notification (décision 2026-11-27-notification-menu-info).
        'actions' => 'Actions',
        // Ce qu'est devenue sa notification (décision 2026-11-20-coches-lecture).
        'delivery' => ['sent' => 'Envoyée', 'delivered' => 'Reçue', 'read' => 'Lue'],
        'open' => 'Ouvrir',
        'markAllRead' => 'Tout marquer comme lu',
        'empty' => "Aucune notification pour l'instant.",
        // Recherche et filtres de la liste (décision 2026-11-20-filtres-notifications).
        'search' => 'Rechercher…',
        'noResults' => 'Aucune notification ne correspond à cette recherche.',
        'unread' => 'Non lue',
        'unreadCount' => 'Notifications non lues : :count',
        'justNow' => "à l'instant",
        'minutesAgo' => 'il y a :count min',
        'hoursAgo' => 'il y a :count h',
        'yesterday' => 'hier',
        // « hier à 10:30 » (décision 2026-11-22-date-carte-heure).
        'yesterdayAt' => 'hier à :time',
        'daysAgo' => 'il y a :count jours',
    ],
];
