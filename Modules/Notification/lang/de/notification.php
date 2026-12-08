<?php

// Module Notification (décision 2026-11-19-contrat-centre-notifications).

return [
    // Filtre « qui agit » de la liste (décision 2026-11-20-filtres-notifications).
    'filter_status' => 'Status',
    // Qui agit, pour un compte du back-office (décision 2026-12-04-acteur-administrateur).
    'administrator' => 'Administrator',
    'filter_type' => 'Typ',
    // Le premier filtre : ce que la notification concerne (décision 2026-12-06-filtre-offre-ou-partenaire).
    'filter_subject' => 'Betrifft',
    'filter_unread' => 'Ungelesen',
    'filter_any' => 'Alle',
    'filter_yes' => 'Ja',
    'filter_no' => 'Nein',
    'pruned' => ':count Benachrichtigung(en) gelöscht: vor mehr als :read_days Tagen gelesen oder älter als :days Tage.',
    // Le nombre de cartes de la liste (décision 2026-11-22-notifications-nombre).
    'count' => '{0} Keine Benachrichtigungen|{1} :count Benachrichtigung|[2,*] :count Benachrichtigungen',
    // Le menu ⋮ de la page d'une notification, servi avec elle (décision 2026-11-27-menu-notification-serveur).
    'menu' => [
        'info' => 'Info',
    ],
];
