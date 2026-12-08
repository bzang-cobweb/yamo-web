<?php

// Module Notification (décision 2026-11-19-contrat-centre-notifications).

return [
    // Filtre « qui agit » de la liste (décision 2026-11-20-filtres-notifications).
    'filter_status' => 'Status',
    // Qui agit, pour un compte du back-office (décision 2026-12-04-acteur-administrateur).
    'administrator' => 'Administrator',
    'filter_type' => 'Type',
    // Le premier filtre : ce que la notification concerne (décision 2026-12-06-filtre-offre-ou-partenaire).
    'filter_subject' => 'About',
    'filter_unread' => 'Unread',
    'filter_any' => 'All',
    'filter_yes' => 'Yes',
    'filter_no' => 'No',
    'pruned' => ':count notification(s) deleted: read more than :read_days days ago, or older than :days days.',
    // Le nombre de cartes de la liste (décision 2026-11-22-notifications-nombre).
    'count' => '{0} No notifications|{1} :count notification|[2,*] :count notifications',
    // Le menu ⋮ de la page d'une notification, servi avec elle (décision 2026-11-27-menu-notification-serveur).
    'menu' => [
        'info' => 'Info',
    ],
];
