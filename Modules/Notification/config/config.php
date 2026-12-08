<?php

return [
    'name' => 'Notification',

    /*
     * Durée de conservation des notifications de l'app, en jours (décision
     * 2026-11-19-contrat-centre-notifications) : au-delà, la tâche quotidienne
     * `notification:prune` les efface.
     */
    'retention_days' => (int) env('NOTIFICATION_RETENTION_DAYS', 90),

    /*
     * Une alerte lue est effacée au bout de ces jours (contrat 2026-12-08-conversations, question 3) ; les messages et
     * les étapes vivent dans les conversations, que ce nettoyage ne touche pas.
     */
    'read_retention_days' => (int) env('NOTIFICATION_READ_RETENTION_DAYS', 30),

    /** Notifications par page de la liste de l'app. */
    'per_page' => 20,
];
