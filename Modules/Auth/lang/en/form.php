<?php

return [
    // Conditions d'utilisation et politique de confidentialité (décision 2026-11-29-consentements).
    'legal' => [
        'accepted' => 'Version :version, accepted on :date.',
        'version' => 'Version :version.',
    ],
    'save' => 'Save',
    // Le bouton des formulaires du profil simplifiés (décision 2026-11-28-formulaires-profil-simplifies).
    'confirm' => 'Confirm',
    // Se connecter : identifiant et mot de passe ; s'inscrire : identifiant, puis code (décision
    // 2026-11-30-connexion-et-inscription-separees).
    'login' => [
        'title' => 'Sign in',
        'submit' => 'Sign in',
        'failed' => 'Incorrect email, phone number or password.',
    ],
    'register_start' => [
        'submit' => 'Continue',
        'has_account' => 'Already have an account?',
    ],
    'register' => [
        'title' => 'Enter your details',
        // L'acceptation des conditions (décision 2026-11-29-consentements).
        'accept_terms' => 'I accept the terms of use and the privacy policy',
        'submit' => 'Create my account',
        'contact_help' => 'An email, a phone number or both: a verification code is sent to each.',
        'steps' => [
            'identity' => 'About you',
            'contact' => 'How to reach you',
            'password' => 'Password',
        ],
    ],
    'code' => [
        'label' => 'Code received',
        'title' => 'Enter the code',
        // L'étape du code (décision 2026-11-28-formulaire-sans-bouton) : titre de la connexion, destination en sous-titre.
        'confirm_title' => "Confirm it's you",
        'sent_email' => 'We sent a code to :destination.',
        'sent_sms' => 'We sent a text message to :destination.',
        // Les deux codes d'un changement d'e-mail ou de numéro (décision 2026-11-29-sous-titres-des-codes).
        'current_sms' => 'Enter the confirmation code sent by SMS to the current number :destination',
        'current_email' => 'Enter the confirmation code sent to the current email address :destination',
        'new_phone' => 'Enter the confirmation code sent by SMS to the new number :destination',
        'new_email' => 'Enter the confirmation code sent to the new email address :destination',
        'submit' => 'Confirm',
        'send' => 'Send the code',
    ],
    // Le sous-titre des formulaires « Adresse e-mail » et « Numéro de téléphone » : où part le premier code (décision
    // 2026-11-29-sous-titres-des-codes).
    'proof' => [
        'sms' => 'A confirmation code will be sent by SMS to the current number :destination',
        'email' => 'A confirmation code will be sent to the current email address :destination',
    ],
    'email' => [
        'add' => 'Add an email address',
        'change' => 'Change email address',
        // Vérifier l'adresse actuelle (décision 2026-11-27-verifier-email-telephone).
        'verify_link' => 'Verify my address',
        'verify_title' => 'Verify my email address',
        'verify_subtitle' => 'A code will be sent to this address.',
        'verified' => 'Email address verified.',
        'not_verified' => 'This address is not verified yet.',
        // Le formulaire simplifié (décision 2026-11-28-formulaires-profil-simplifies).
        // L'ancienne adresse reçoit aussi un e-mail (décision 2026-11-29-changement-email-securise).
        'not_verified_notice' => 'This email address is not verified yet.',
        'help' => 'An email will be sent to this address.',
    ],
    // « Prénom d'usage » (décision 2026-11-29-prenom-d-usage-sous-titre).
    'preferred_name' => [
        'subtitle' => 'This is how your name will appear to advertisers and guests.',
    ],
    'phone' => [
        'add' => 'Add a phone number',
        'change' => 'Change phone number',
        'verify_link' => 'Resend the code',
        'verify_title' => 'Verify my number',
        'verify_subtitle' => 'A code will be sent by SMS to this number.',
        'verified' => 'Phone number verified.',
        'not_verified' => 'This number is not verified yet.',
        // Le formulaire du numéro principal (décision 2026-11-29-numero-et-numeros-supplementaires).
        'not_verified_notice' => 'This number is not verified yet.',
    ],
    'password_forgot' => [
        'title' => 'Forgot password',
        'subtitle' => 'Enter the email or phone number of your account: we will send you a code.',
        'subtitle_email' => 'Enter the email of your account: we will send you a code.',
        'subtitle_phone' => 'Enter the phone number of your account: we will send you a code.',
    ],
    'password_reset' => [
        'title' => 'New password',
        'submit' => 'Change password',
    ],
    // L'étape du mot de passe, après le code (décision 2026-11-28-connexion-panneau).
    'session' => [
        'new_password' => [
            'title' => 'Choose your password',
            'submit' => 'Continue',
        ],
        'password_missing' => 'Choose a password first.',
    ],
    'personal' => [
        'title' => 'Personal information',
    ],
    'password' => [
        'page_title' => 'Password',
        'title' => 'Change password',
        'create_title' => 'Create a password',
        'submit' => 'Change password',
        'help' => 'At least 8 characters.',
    ],
    'preferences' => [
        'title' => 'Preferences',
        'locale_help' => 'Language of the app.',
        // L'apparence de l'app (décision 2026-11-30-preference-apparence).
        'appearance' => 'Appearance',
        'appearances' => [
            'system' => 'Same as the phone',
            'light' => 'Light',
            'dark' => 'Dark',
        ],
    ],
    'delete_account' => [
        'title' => 'Delete my account',
        'warning' => 'Your account will be deactivated and your devices signed out. In :days days, your personal data and photos will be permanently deleted; until then, sign in again to recover your account. Your username will remain on your messages, reviews and bookings.',
        // Ce que deviennent ses réservations (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        'cancelled' => '{1} Your upcoming booking will be cancelled for good and the other member will be told.|[2,*] Your :count upcoming bookings will be cancelled for good and the other members will be told.',
        'kept' => '{1} Your current stay continues: the other member keeps your phone number until it ends.|[2,*] Your :count current stays continue: the other members keep your phone number until they end.',
        'kept_visits' => "{1} Today's visit goes ahead: the other member keeps your phone number until tonight.|[2,*] Your :count visits today go ahead: the other members keep your phone number until tonight.",
        'why' => 'Tell us why you are leaving: a code will then be sent to you to confirm.',
        'reason' => 'Why are you leaving?',
        'reason_help' => 'Your answer is read by our team and helps us improve :app.',
        'no_destination' => 'Add an email address or a phone number to receive the confirmation code.',
        'submit' => 'Delete my account',
        'last_super_admin' => 'You are the last super administrator: appoint another one before deleting your account.',
        'emptied' => ':count account(s) emptied.',
    ],

    // Âge minimum (décision 2026-11-19-age-minimum).
    'birth_date' => [
        'too_young' => 'You must be at least :age years old.',
        'help' => 'At least :age years old.',
    ],
];
