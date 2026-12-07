<?php

// The owner's rating of a member, after a completed request (decision 2026-12-07-noter-le-membre).
return [
    'button' => 'Rate the member',
    'create_title' => 'Rate the member',
    'edit_title' => 'Edit my rating',
    'rating' => 'Rating',
    'comment' => 'Comment',
    'comment_placeholder' => 'Punctuality, care for the place, communication… (optional)',
    'save' => 'Save',
    'saved' => 'Rating saved.',
    'not_completed' => 'You can rate the member once the request is completed.',
    'edit_expired' => 'Your rating can no longer be changed.',
    'notify' => [
        'subject' => 'You have been rated after “:offer”',
        'body' => ':author rated you :rating/5 after your stay at “:offer” (:period).',
        'body_visit' => ':author rated you :rating/5 after your visit of “:offer” (:period).',
        'sms' => ':app: :author rated you :rating/5 after your stay at “:offer”.',
        'sms_visit' => ':app: :author rated you :rating/5 after your visit of “:offer”.',
    ],
    // L'invitation du propriétaire, le lendemain d'un séjour terminé (décision 2026-12-07-invitations-avis-sejour).
    'invite' => [
        'title' => 'Rate the member',
        'subject' => 'Rate :guest after “:offer”',
        'body' => ':guest\'s stay at “:offer” (:period) is over. Give them a rating.',
        'sms' => ':app: :guest\'s stay at “:offer” is over. Rate them in the app.',
        'open_app' => 'Open the app to rate the member.',
        'sent' => ':count invitation(s) à noter le membre envoyée(s).',
    ],
    // Le type « Avis » des notifications (décision 2026-12-07-invitations-avis-sejour).
    'filter_type' => 'Reviews',
];
