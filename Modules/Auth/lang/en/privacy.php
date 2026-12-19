<?php

// Confidentialité du profil (décision 2026-11-27-confidentialite).
return [
    'visibility' => [
        'title' => 'Visibility',
        'label' => 'Who can see my profile',
        'help' => 'Identified members: those whose identity document was checked by the team. Only my exchanges: members you wrote to or sent a request to, and those you replied to or whose request you accepted. They always see your profile.',
        'show_photo' => 'Show my profile photo',
        'show_photo_help' => 'To members who can see your profile, next to your name in their notifications and under your reviews.',
        'show_description' => 'Show my description',
        'show_description_help' => 'On your profile, to members who can see it.',
        'show_offers' => 'Show my listings',
        'show_offers_help' => 'Your published listings, on your profile.',
        'show_location' => 'Show my city and country',
        'show_location_help' => 'On your profile, to members who can see it. Never under your reviews.',
        'show_birth_year' => 'Show my year of birth',
        'show_birth_year_help' => 'On your profile, to members who can see it. Never your full date of birth.',
        'options' => [
            'anyone' => 'Anyone on :app',
            'identified' => 'Identified members',
            'connections' => 'Only my exchanges',
        ],
    ],
    'data' => [
        'title' => 'My data',
        'subtitle' => 'We prepare a file of your data (JSON) and send it to your verified email address. A code is sent to you first to confirm the request.',
        'submit' => 'Request my data',
        'sent' => 'Your data has been sent by email.',
        'no_verified_email' => 'Verify your email address first: your data is only sent to a verified address.',
        'mail' => [
            'subject' => 'Your :app data',
            'intro' => 'Attached are the data of your :app account, in JSON format.',
            'ignore' => 'If you did not make this request, change your email address from your profile and contact us.',
        ],
    ],
];
