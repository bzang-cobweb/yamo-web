<?php

// The owner's rating of a member, after a completed request (decision 2026-12-07-noter-le-membre).
return [
    'button' => 'Leave your review',
    'create_title' => 'Leave your review',
    'edit_title' => 'Edit your review',
    // Son avis donné, sur la page de la demande (décision 2026-12-07-avis-proprietaire-page-demande).
    'mine' => 'Your review',
    'rating' => 'Rating',
    'comment' => 'Comment',
    'comment_placeholder' => 'Punctuality, care for the place, communication…',
    'save' => 'Post your review',
    'saved' => 'Rating saved.',
    'not_completed' => 'You can rate the guest once the booking is completed.',
    'notify' => [
        'subject' => 'You have been rated after “:offer”',
        'body' => ':author rated you :rating/5 after your stay at “:offer” (:period).',
        'body_visit' => ':author rated you :rating/5 after your visit of “:offer” (:period).',
        'sms' => ':app: :author rated you :rating/5 after your stay at “:offer”.',
        'sms_visit' => ':app: :author rated you :rating/5 after your visit of “:offer”.',
        // Tant que le membre peut encore donner son avis : sans la note (décision 2026-12-12-noter-le-client-en-premier).
        'body_hidden' => ':author reviewed you after your stay at “:offer” (:period). Leave yours to read it.',
        'body_hidden_visit' => ':author reviewed you after your visit of “:offer” (:period). Leave yours to read it.',
        'sms_hidden' => ':app: :author reviewed you after your stay at “:offer”. Leave yours in the app to read it.',
        'sms_hidden_visit' => ':app: :author reviewed you after your visit of “:offer”. Leave yours in the app to read it.',
    ],
    // Trois jours avant la date limite des avis, à l'annonceur.
    'reminder' => [
        'subject' => 'Last days to rate :guest after “:offer”',
        'body' => 'You have until :date to rate :guest after their stay at “:offer” (:period).',
        'sms' => ':app: you have until :date to rate :guest after their stay at “:offer”.',
    ],
    // L'invitation du propriétaire, le lendemain d'un séjour terminé (décision 2026-12-07-invitations-avis-sejour).
    'invite' => [
        'title' => 'Rate the guest',
        'subject' => 'Rate :guest after “:offer”',
        'body' => ':guest\'s stay :period at “:offer”.',
        'sms' => ':app: :guest\'s stay at “:offer” is over. Rate them in the app.',
        'open_app' => 'Open the app to rate the guest.',
        'sent' => ':count invitation(s) to rate the guest sent.',
    ],
    // Le type « Avis » des notifications (décision 2026-12-07-invitations-avis-sejour).
    'filter_type' => 'Reviews',
    'to_review' => '{1} :count review to leave|[2,*] :count reviews to leave',
    // Le formulaire : l'avis de l'autre déjà donné, à l'aveugle (décision 2026-12-09-avis-formulaire-note).
    'other_given' => 'The guest has already left their review: you will read it once yours is sent.',
];
