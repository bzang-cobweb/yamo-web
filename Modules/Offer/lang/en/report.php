<?php

// Report a listing (contract 2026-12-21-signaler-une-annonce); the reason, message, sending and follow-up are those of a
// member report (`auth::report`).
return [
    'link' => 'Report this listing',
    'title' => 'Report a listing',
    'description' => 'Tell us what is wrong: the team will review this listing. The advertiser will not know you reported it. You will follow your report in Messages.',
    'message_help' => 'What is wrong with the listing, to help the team.',
    'already' => 'You have already reported this listing.',
    'already_notice' => 'You have already reported this listing. Follow your report in Messages, or in Profile › Privacy › Reports.',
    // Report a review, or an advertiser's reply (contract 2027-01-01-signaler-un-avis).
    'review' => [
        'reported' => 'Review concerned',
        'title' => 'Report a review',
        'read' => 'View the review',
        'read_title' => 'Review',
        'link' => 'Report the review',
        'description' => 'Tell us what is wrong: the team will review it. Its author will not know you reported it. A review is not removed because it is negative.',
        'message_help' => 'What is wrong with this text, to help the team.',
        'already' => 'You have already reported this review.',
    ],
    'reply' => [
        'reported' => 'Reply concerned',
        'title' => 'Report a reply',
        'link' => 'Report the reply',
        'see' => 'See my report (reply)',
        'description' => 'Tell us what is wrong: the team will look at this reply. Its author will not know you reported it. A reply is not removed because it contradicts you.',
        'already' => 'You have already reported this reply.',
    ],
];
