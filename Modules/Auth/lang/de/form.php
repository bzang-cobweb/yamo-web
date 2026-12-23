<?php

return [
    // Conditions d'utilisation et politique de confidentialité (décision 2026-11-29-consentements).
    'legal' => [
        'accepted' => 'Version :version, akzeptiert am :date.',
        'version' => 'Version :version.',
    ],
    'save' => 'Speichern',
    // Le bouton des formulaires du profil simplifiés (décision 2026-11-28-formulaires-profil-simplifies).
    'confirm' => 'Bestätigen',
    // Se connecter : identifiant et mot de passe ; s'inscrire : identifiant, puis code (décision
    // 2026-11-30-connexion-et-inscription-separees).
    'login' => [
        'title' => 'Anmelden',
        'submit' => 'Anmelden',
        'failed' => 'E-Mail, Telefonnummer oder Passwort falsch.',
    ],
    'register_start' => [
        'submit' => 'Weiter',
        'has_account' => 'Schon ein Konto?',
    ],
    'register' => [
        'title' => 'Geben Sie Ihre Daten ein',
        // L'acceptation des conditions (décision 2026-11-29-consentements).
        'accept_terms' => 'Ich akzeptiere die Nutzungsbedingungen und die Datenschutzerklärung',
        'submit' => 'Mein Konto erstellen',
        'contact_help' => 'Eine E-Mail-Adresse, eine Telefonnummer oder beides: An jede wird ein Bestätigungscode gesendet.',
        'steps' => [
            'identity' => 'Über Sie',
            'contact' => 'So erreichen wir Sie',
            'password' => 'Passwort',
        ],
    ],
    'code' => [
        'label' => 'Erhaltener Code',
        'title' => 'Code eingeben',
        // L'étape du code (décision 2026-11-28-formulaire-sans-bouton) : titre de la connexion, destination en sous-titre.
        'confirm_title' => 'Bestätigen Sie, dass Sie es sind',
        'sent_email' => 'Wir haben einen Code an :destination gesendet.',
        'sent_sms' => 'Wir haben eine SMS an :destination gesendet.',
        // Les deux codes d'un changement d'e-mail ou de numéro (décision 2026-11-29-sous-titres-des-codes).
        'current_sms' => 'Geben Sie den Bestätigungscode ein, der per SMS an die aktuelle Nummer :destination gesendet wurde',
        'current_email' => 'Geben Sie den Bestätigungscode ein, der an die aktuelle E-Mail-Adresse :destination gesendet wurde',
        'new_phone' => 'Geben Sie den Bestätigungscode ein, der per SMS an die neue Nummer :destination gesendet wurde',
        'new_email' => 'Geben Sie den Bestätigungscode ein, der an die neue E-Mail-Adresse :destination gesendet wurde',
        'submit' => 'Bestätigen',
        'send' => 'Code senden',
    ],
    // Le sous-titre des formulaires « Adresse e-mail » et « Numéro de téléphone » : où part le premier code (décision
    // 2026-11-29-sous-titres-des-codes).
    'proof' => [
        'sms' => 'Ein Bestätigungscode wird per SMS an die aktuelle Nummer :destination gesendet',
        'email' => 'Ein Bestätigungscode wird an die aktuelle E-Mail-Adresse :destination gesendet',
    ],
    'email' => [
        'add' => 'E-Mail-Adresse hinzufügen',
        'change' => 'E-Mail-Adresse ändern',
        // Vérifier l'adresse actuelle (décision 2026-11-27-verifier-email-telephone).
        'verify_link' => 'Meine Adresse bestätigen',
        'verify_title' => 'Meine E-Mail-Adresse bestätigen',
        'verify_subtitle' => 'An diese Adresse wird ein Code gesendet.',
        'verified' => 'E-Mail-Adresse bestätigt.',
        'not_verified' => 'Diese Adresse ist noch nicht bestätigt.',
        // Le formulaire simplifié (décision 2026-11-28-formulaires-profil-simplifies).
        // L'ancienne adresse reçoit aussi un e-mail (décision 2026-11-29-changement-email-securise).
        'not_verified_notice' => 'Diese E-Mail-Adresse ist noch nicht bestätigt.',
        'help' => 'An diese Adresse wird eine E-Mail gesendet.',
    ],
    // « Prénom d'usage » (décision 2026-11-29-prenom-d-usage-sous-titre).
    'preferred_name' => [
        'subtitle' => 'So wird Ihr Name Anbietern und Gästen angezeigt.',
    ],
    'phone' => [
        'add' => 'Telefonnummer hinzufügen',
        'change' => 'Telefonnummer ändern',
        'verify_link' => 'Code erneut senden',
        'verify_title' => 'Meine Nummer bestätigen',
        'verify_subtitle' => 'An diese Nummer wird ein Code per SMS gesendet.',
        'verified' => 'Telefonnummer bestätigt.',
        'not_verified' => 'Diese Nummer ist noch nicht bestätigt.',
        // Le formulaire du numéro principal (décision 2026-11-29-numero-et-numeros-supplementaires).
        'not_verified_notice' => 'Diese Nummer ist noch nicht bestätigt.',
    ],
    'password_forgot' => [
        'title' => 'Passwort vergessen',
        'subtitle' => 'Geben Sie die E-Mail-Adresse oder Telefonnummer Ihres Kontos ein: Wir senden Ihnen einen Code.',
        'subtitle_email' => 'Geben Sie die E-Mail-Adresse Ihres Kontos ein: Wir senden Ihnen einen Code.',
        'subtitle_phone' => 'Geben Sie die Telefonnummer Ihres Kontos ein: Wir senden Ihnen einen Code.',
    ],
    'password_reset' => [
        'title' => 'Neues Passwort',
        'submit' => 'Passwort ändern',
    ],
    // L'étape du mot de passe, après le code (décision 2026-11-28-connexion-panneau).
    'session' => [
        'new_password' => [
            'title' => 'Wählen Sie Ihr Passwort',
            'submit' => 'Weiter',
        ],
        'password_missing' => 'Wählen Sie zuerst ein Passwort.',
    ],
    'personal' => [
        'title' => 'Persönliche Angaben',
    ],
    'password' => [
        'page_title' => 'Passwort',
        'title' => 'Passwort ändern',
        'create_title' => 'Passwort erstellen',
        'submit' => 'Passwort ändern',
        'help' => 'Mindestens 8 Zeichen.',
    ],
    'preferences' => [
        'title' => 'Einstellungen',
        'locale_help' => 'Sprache der App.',
        // L'apparence de l'app (décision 2026-11-30-preference-apparence).
        'appearance' => 'Darstellung',
        'appearances' => [
            'system' => 'Wie das Telefon',
            'light' => 'Hell',
            'dark' => 'Dunkel',
        ],
    ],
    'delete_account' => [
        'title' => 'Mein Konto löschen',
        'warning' => 'Ihr Konto wird deaktiviert und Ihre Geräte werden abgemeldet. In :days Tagen werden Ihre persönlichen Daten und Ihre Fotos endgültig gelöscht; bis dahin melden Sie sich erneut an, um Ihr Konto wiederherzustellen. Ihr Benutzername bleibt bei Ihren Nachrichten, Bewertungen und Buchungen sichtbar.',
        // Ce que deviennent ses réservations (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        'cancelled' => '{1} Ihre bevorstehende Buchung wird endgültig storniert und das andere Mitglied benachrichtigt.|[2,*] Ihre :count bevorstehenden Buchungen werden endgültig storniert und die anderen Mitglieder benachrichtigt.',
        'kept' => '{1} Ihr laufender Aufenthalt geht weiter: Das andere Mitglied behält Ihre Telefonnummer bis zum Ende.|[2,*] Ihre :count laufenden Aufenthalte gehen weiter: Die anderen Mitglieder behalten Ihre Telefonnummer bis zum Ende.',
        'kept_visits' => '{1} Ihre heutige Besichtigung findet statt: Das andere Mitglied behält Ihre Telefonnummer bis heute Abend.|[2,*] Ihre :count heutigen Besichtigungen finden statt: Die anderen Mitglieder behalten Ihre Telefonnummer bis heute Abend.',
        'why' => 'Sagen Sie uns, warum Sie gehen: Danach erhalten Sie einen Code zur Bestätigung.',
        'reason' => 'Warum gehen Sie?',
        'reason_help' => 'Ihre Antwort wird von unserem Team gelesen und hilft uns, :app zu verbessern.',
        'no_destination' => 'Fügen Sie eine E-Mail-Adresse oder eine Telefonnummer hinzu, um den Bestätigungscode zu erhalten.',
        'submit' => 'Mein Konto löschen',
        'last_super_admin' => 'Sie sind der letzte Super-Administrator: Ernennen Sie einen anderen, bevor Sie Ihr Konto löschen.',
        'emptied' => ':count Konto/Konten geleert.',
    ],

    // Âge minimum (décision 2026-11-19-age-minimum).
    'birth_date' => [
        'too_young' => 'Sie müssen mindestens :age Jahre alt sein.',
        'help' => 'Mindestens :age Jahre.',
    ],
];
