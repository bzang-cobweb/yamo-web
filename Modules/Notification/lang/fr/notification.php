<?php

// Module Notification (décision 2026-11-19-contrat-centre-notifications).

return [
    // Filtre « qui agit » de la liste (décision 2026-11-20-filtres-notifications).
    'filter_status' => 'Statut',
    // Qui agit, pour un compte du back-office (décision 2026-12-04-acteur-administrateur).
    'administrator' => 'Administrateur',
    'filter_type' => 'Type',
    // Le premier filtre : ce que la notification concerne (décision 2026-12-06-filtre-offre-ou-partenaire).
    'filter_subject' => 'Concerne',
    'filter_unread' => 'Non lues',
    'filter_any' => 'Tous',
    'filter_yes' => 'Oui',
    'filter_no' => 'Non',
    'pruned' => ':count notification(s) effacée(s) : lues depuis plus de :read_days jours, ou de plus de :days jours.',
    // Le nombre de cartes de la liste (décision 2026-11-22-notifications-nombre).
    'count' => '{0} Aucune notification|{1} :count notification|[2,*] :count notifications',
    // Le menu ⋮ de la page d'une notification, servi avec elle (décision 2026-11-27-menu-notification-serveur).
    'menu' => [
        'info' => 'Info',
    ],
];
