<?php

// Confidentialité du profil (décision 2026-11-27-confidentialite).
return [
    'visibility' => [
        'title' => 'Sichtbarkeit',
        'label' => 'Wer mein Profil sehen kann',
        'help' => 'Identifizierte Mitglieder: deren Ausweis vom Team geprüft wurde. Nur meine Kontakte: Mitglieder, denen Sie geschrieben oder eine Anfrage gesendet haben, und die, denen Sie geantwortet oder deren Anfrage Sie angenommen haben. Diese sehen Ihr Profil immer.',
        'show_photo' => 'Mein Profilbild anzeigen',
        'show_photo_help' => 'Mitgliedern, die Ihr Profil sehen können, neben Ihrem Namen in deren Benachrichtigungen und unter Ihren Bewertungen.',
        'show_description' => 'Meine Beschreibung anzeigen',
        'show_description_help' => 'In Ihrem Profil, für Mitglieder, die es sehen können.',
        'show_offers' => 'Meine Anzeigen anzeigen',
        'show_offers_help' => 'Ihre veröffentlichten Anzeigen, in Ihrem Profil.',
        'show_location' => 'Meine Stadt und mein Land anzeigen',
        'show_location_help' => 'In Ihrem Profil, für Mitglieder, die es sehen können. Nie unter Ihren Bewertungen.',
        'show_birth_year' => 'Mein Geburtsjahr anzeigen',
        'show_birth_year_help' => 'In Ihrem Profil, für Mitglieder, die es sehen können. Nie Ihr vollständiges Geburtsdatum.',
        'options' => [
            'anyone' => 'Alle auf :app',
            'identified' => 'Identifizierte Mitglieder',
            'connections' => 'Nur meine Kontakte',
        ],
    ],
    'data' => [
        'title' => 'Meine Daten',
        'subtitle' => 'Wir erstellen eine Datei Ihrer Daten (JSON) und senden sie an Ihre bestätigte E-Mail-Adresse. Zuerst erhalten Sie einen Code, um die Anfrage zu bestätigen.',
        'submit' => 'Meine Daten anfordern',
        'sent' => 'Ihre Daten wurden per E-Mail gesendet.',
        'no_verified_email' => 'Bestätigen Sie zuerst Ihre E-Mail-Adresse: Ihre Daten werden nur an eine bestätigte Adresse gesendet.',
        'mail' => [
            'subject' => 'Ihre :app-Daten',
            'intro' => 'Im Anhang finden Sie die Daten Ihres :app-Kontos im JSON-Format.',
            'ignore' => 'Wenn Sie diese Anfrage nicht gestellt haben, ändern Sie Ihre E-Mail-Adresse in Ihrem Profil und kontaktieren Sie uns.',
        ],
    ],
];
