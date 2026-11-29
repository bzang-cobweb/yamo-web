<?php

// Identifizierung eines Kontos (Entscheidung 2026-11-25-identification).
return [
    'title' => 'Identität bestätigen',
    'documents' => 'Ausweisdokument',
    'documents_help' => 'Gut lesbare Fotos Ihres Personalausweises, Reisepasses oder Führerscheins (Vorder- und Rückseite). Nur das Team sieht sie.',
    'add' => 'Fotos hinzufügen',
    'submit' => 'Senden',
    'sent' => 'Danke! Das Team prüft Ihr Ausweisdokument.',
    'not_shared' => 'Wir geben diese Informationen nicht weiter.',
    'country' => 'Ausstellungsland',
    'document_type' => 'Art des Ausweises',
    'document_types' => [
        'driving_licence' => 'Führerschein',
        'passport' => 'Reisepass',
        'identity_card' => 'Personalausweis',
    ],
    'subtitle' => [
        'missing' => 'Senden Sie ein Ausweisdokument: Sobald das Team es geprüft hat, wird Ihr Profil als identifiziert angezeigt.',
        'identified' => 'Ihr Konto ist seit dem :date identifiziert. Wenn Sie das Dokument ändern, wird es erneut geprüft.',
    ],
    // En cours de vérification : en note (décision 2026-11-29-identification-en-cours-en-note).
    'notice' => [
        'pending' => 'Das Team prüft Ihr Ausweisdokument.',
    ],
    // L'accord pour la vérification (décision 2026-11-29-consentements).
    'consent' => 'Ich bin einverstanden, dass das yamo-Team meinen Ausweis prüft',
    'consent_help' => 'Er dient nur zur Prüfung Ihrer Identität, damit Ihr Profil als „identifiziert“ angezeigt wird und Sie Unterkünfte veröffentlichen können. Nur das yamo-Team sieht ihn; er wird anderen Mitgliedern nie angezeigt. Er wird aufbewahrt, solange Ihr Konto besteht, und :days Tage nach dessen Löschung gelöscht.',
    'admin' => [
        'section' => 'Identifizierung',
        'identified_at' => 'Identifizierungsdatum',
        'country' => 'Ausstellungsland',
        'document_type' => 'Art des Ausweises',
        'documents' => 'Ausweisdokumente',
        'no_documents' => 'Kein Dokument gesendet.',
        'validate' => 'Identität bestätigen',
        'validated' => 'Identität bestätigt.',
        'revoke' => 'Identifizierung entfernen',
        'revoked' => 'Identifizierung entfernt.',
        'identified' => 'Identifiziert',
        // Le filtre des comptes à vérifier (décision 2026-11-29-filtre-identite-a-verifier).
        'pending_filter' => 'Identität zu prüfen',
        // Validées puis retirées par l'utilisateur (décision 2026-11-29-identite-revalidee-et-archivee).
        'archive' => 'Früher bestätigte Dokumente',
    ],
];
