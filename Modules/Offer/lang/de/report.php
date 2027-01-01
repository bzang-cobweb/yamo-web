<?php

// Ein Inserat melden (Vertrag 2026-12-21-signaler-une-annonce); Grund, Nachricht, Versand und Verlauf wie bei der Meldung
// eines Mitglieds (`auth::report`).
return [
    'link' => 'Inserat melden',
    'title' => 'Inserat melden',
    'description' => 'Sagen Sie uns, was nicht stimmt: Das Team prüft dieses Inserat. Der Anbieter erfährt nicht, dass Sie es gemeldet haben. Sie verfolgen Ihre Meldung unter Nachrichten.',
    'message_help' => 'Was am Inserat nicht stimmt, um dem Team zu helfen.',
    'already' => 'Sie haben dieses Inserat bereits gemeldet.',
    'already_notice' => 'Sie haben dieses Inserat bereits gemeldet. Verfolgen Sie Ihre Meldung unter Nachrichten oder unter Profil › Datenschutz › Meldungen.',
    // Eine Bewertung oder die Antwort eines Anbieters melden (Vertrag 2027-01-01-signaler-un-avis).
    'review' => [
        'reported' => 'Betroffene Bewertung',
        'title' => 'Bewertung melden',
        'read' => 'Bewertung ansehen',
        'read_title' => 'Bewertung',
        'link' => 'Bewertung melden',
        'description' => 'Sagen Sie uns, was nicht stimmt: Das Team prüft diese Bewertung. Der Verfasser erfährt nicht, dass Sie sie gemeldet haben. Eine Bewertung wird nicht entfernt, weil sie negativ ist.',
        'message_help' => 'Was an diesem Text nicht stimmt, um dem Team zu helfen.',
        'already' => 'Sie haben diese Bewertung bereits gemeldet.',
    ],
    'reply' => [
        'reported' => 'Betroffene Antwort',
        'title' => 'Antwort melden',
        'link' => 'Antwort melden',
        'see' => 'Meine Meldung ansehen (Antwort)',
        'description' => 'Sagen Sie uns, was nicht stimmt: Das Team prüft diese Antwort. Der Verfasser erfährt nicht, dass Sie sie gemeldet haben. Eine Antwort wird nicht entfernt, weil sie Ihnen widerspricht.',
        'already' => 'Sie haben diese Antwort bereits gemeldet.',
    ],
];
