<?php

// Confidentialité du profil (décision 2026-11-27-confidentialite).
return [
    'visibility' => [
        'title' => 'Sichtbarkeit',
        'subtitle' => 'Wählen Sie, wer Ihr Profil sehen kann.',
        'label' => 'Wer mein Profil sehen kann',
        'help' => 'Identifizierte Mitglieder: deren Ausweis vom Team geprüft wurde. Eigentümer: Mitglieder mit mindestens einem Angebot. Meine Kontakte: Mitglieder, mit denen Sie eine Anfrage oder einen Nachrichtenaustausch zu einem Angebot haben.',
        'show_photo' => 'Mein Profilbild anzeigen',
        'show_photo_help' => 'Mitgliedern, die Ihr Profil sehen können, und neben Ihrem Namen in deren Benachrichtigungen.',
        'options' => [
            'anyone' => 'Alle auf :app',
            'identified' => 'Identifizierte Mitglieder',
            'owners' => 'Eigentümer',
            'connections' => 'Meine Kontakte',
            'owners_and_connections' => 'Eigentümer und meine Kontakte',
        ],
    ],
    'reviews' => [
        'label' => 'Mein Land, meine Region und meine Stadt anzeigen',
        'help' => 'Unter Ihren Bewertungen, neben Ihrem Vornamen.',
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
