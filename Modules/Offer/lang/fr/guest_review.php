<?php

// La note d'un membre par le propriétaire, après une demande terminée (décision 2026-12-07-noter-le-membre).
return [
    'button' => 'Laisser votre avis',
    'create_title' => 'Laisser votre avis',
    'edit_title' => 'Modifier votre avis',
    // Son avis donné, sur la page de la demande (décision 2026-12-07-avis-proprietaire-page-demande).
    'mine' => 'Votre avis',
    'rating' => 'Note',
    'comment' => 'Commentaire',
    'comment_placeholder' => 'Ponctualité, respect des lieux, échanges…',
    'save' => 'Publier votre avis',
    'saved' => 'Note enregistrée.',
    'not_completed' => 'Vous pourrez noter le client une fois la réservation terminée.',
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
        'title' => 'Noter le client',
        'subject' => 'Noter :guest après « :offer »',
        'body' => 'Le séjour de :guest :period à « :offer ».',
        'sms' => ':app : le séjour de :guest à « :offer » est terminé. Donnez-lui une note dans l\'app.',
        'open_app' => 'Ouvrez l\'app pour noter le client.',
        'sent' => ':count invitation(s) à noter le client envoyée(s).',
    ],
    // Le type « Avis » des notifications (décision 2026-12-07-invitations-avis-sejour).
    'filter_type' => 'Avis',
    // « Avis » de la page d'une offre : ses séjours terminés (décision 2026-12-07-avis-proprietaire-page-demande).
    'stays_count' => '{0} Aucun séjour terminé|{1} :count séjour terminé|[2,*] :count séjours terminés',
    'to_review' => '{1} :count avis à donner|[2,*] :count avis à donner',
    // Le formulaire : l'avis de l'autre déjà donné, à l'aveugle (décision 2026-12-09-avis-formulaire-note).
    'other_given' => 'Le client a déjà donné son avis : vous le lirez une fois le vôtre envoyé.',
];
