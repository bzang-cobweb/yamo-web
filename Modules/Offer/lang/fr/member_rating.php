<?php

// La note d'un membre par le propriétaire, après une demande terminée (décision 2026-12-07-noter-le-membre).
return [
    'button' => 'Noter le membre',
    'create_title' => 'Noter le membre',
    'edit_title' => 'Modifier ma note',
    'rating' => 'Note',
    'comment' => 'Commentaire',
    'comment_placeholder' => 'Ponctualité, respect des lieux, échanges… (facultatif)',
    'save' => 'Enregistrer',
    'saved' => 'Note enregistrée.',
    'not_completed' => 'Vous pourrez noter le membre une fois la demande terminée.',
    'edit_expired' => 'Votre note ne peut plus être modifiée.',
    'notify' => [
        'subject' => 'Vous avez été noté après « :offer »',
        'body' => ':author vous a donné la note de :rating/5 après votre séjour à « :offer » (:period).',
        'body_visit' => ':author vous a donné la note de :rating/5 après votre visite de « :offer » (:period).',
        'sms' => ':app : :author vous a donné la note de :rating/5 après votre séjour à « :offer ».',
        'sms_visit' => ':app : :author vous a donné la note de :rating/5 après votre visite de « :offer ».',
    ],
    // L'invitation du propriétaire, le lendemain d'un séjour terminé (décision 2026-12-07-invitations-avis-sejour).
    'invite' => [
        'title' => 'Noter le membre',
        'subject' => 'Noter :guest après « :offer »',
        'body' => 'Le séjour de :guest à « :offer » (:period) est terminé. Donnez-lui une note.',
        'sms' => ':app : le séjour de :guest à « :offer » est terminé. Donnez-lui une note dans l\'app.',
        'open_app' => 'Ouvrez l\'app pour noter le membre.',
        'sent' => ':count invitation(s) à noter le membre envoyée(s).',
    ],
    // Le type « Avis » des notifications (décision 2026-12-07-invitations-avis-sejour).
    'filter_type' => 'Avis',
];
