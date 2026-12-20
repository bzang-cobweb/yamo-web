<?php

// Textes de l'interface de l'app mobile, servis par GET /api/v1/messages
// (App\Support\MobileMessages). Variables au format :name.

return [
    'tabs' => [
        'home' => 'Startseite',
        // L'onglet de recherche des offres (décision 2026-11-23-onglet-recherche).
        'search' => 'Suche',
        // L'onglet à l'icône du logo : réservations, favoris, offres, partenaires (demande du 2026-12-01).
        'space' => 'Mein Bereich',
        'profile' => 'Profil',
    ],
    'auth' => [
        'createAccount' => 'Konto erstellen',
        'codeSent' => 'Code gesendet an :destination.',
        'resend' => 'Code erneut senden',
        'resent' => 'Neuer Code gesendet.',
        'accountDeleted' => 'Ihr Konto wurde gelöscht.',
        'restoreTitle' => 'Mein Konto wiederherstellen',
        'restoreMessage' => 'Ihr Konto wird am :date endgültig gelöscht. Möchten Sie es wiederherstellen?',
        'restoreConfirm' => 'Mein Konto wiederherstellen',
        'restoreCancel' => 'Abbrechen',
        'accountRestored' => 'Ihr Konto wurde wiederhergestellt.',
        'previousStep' => 'Vorheriger Schritt',
        'signIn' => 'Anmelden',
        'signInOrUp' => 'Anmelden oder registrieren',
        'registerIntro' => 'Noch kein Konto mit dieser Kennung: Erstellen Sie es mit wenigen Angaben.',
        // Le titre du panneau de connexion selon l'étape (décision 2026-11-28-formulaire-sans-bouton).
        'panel' => [
            'signIn' => 'Anmelden',
            'signUp' => 'Registrieren',
        ],
        'guest' => [
            'notifications' => 'Melden Sie sich an, um Ihre Buchungen und Nachrichten zu verfolgen.',
            'notificationsSubtitle' => 'Ihre Buchungen und Nachrichten erscheinen hier.',
            'profile' => 'Melden Sie sich an, um Ihre Buchungen und Ihre Angebote zu verwalten.',
            'profileSubtitle' => 'Melden Sie sich an oder erstellen Sie Ihr Konto.',
        ],
        // Le panneau « Se connecter ou s'inscrire » (décision 2026-11-28-connexion-panneau).
        'welcomeBack' => 'Willkommen zurück, :name',
        'welcomeNote' => [
            'email' => 'Wir senden Ihnen einen Code per E-Mail, um Sie anzumelden.',
            'sms' => 'Wir senden Ihnen einen Code per SMS, um Sie anzumelden.',
        ],
        'notYou' => 'Nicht Sie?',
        'codeSentTo' => 'Wir haben einen Code an :destination gesendet.',
        'didntGetIt' => 'Nicht erhalten?',
        'sendNewCode' => 'Neuen Code senden',
        // Le titre de la page du code du profil (décision 2026-11-28-profil-pages).
        'confirmationCode' => 'Bestätigungscode',
        'tryAnotherWay' => 'Anders versuchen',
        // Inscription d'un identifiant connu ; mot de passe changé (décision 2026-11-30-connexion-et-inscription-separees).
        'accountExists' => 'Mit dieser E-Mail-Adresse oder Telefonnummer gibt es bereits ein Konto. Melden Sie sich mit Ihrem Passwort an.',
        'passwordChanged' => 'Ihr Passwort wurde geändert. Melden Sie sich mit dem neuen an.',
        'forgotPassword' => 'Passwort vergessen?',
    ],
    'profile' => [
        'personalInfo' => 'Persönliche Angaben',
        'details' => 'Meine Angaben',
        'privacy' => 'Datenschutz',
        'reports' => 'Meine Meldungen',
        'blockedMembers' => 'Blockierte Mitglieder',
        'identity' => 'Identifizierung',
        'password' => 'Passwort',
        'preferences' => 'Einstellungen',
        'addresses' => 'Meine Adressen',
        'phone' => 'Telefonnummer',
        'extraPhones' => 'Weitere Nummern',
        'email' => 'E-Mail-Adresse',
        'preferredName' => 'Benutzername',
        // La ligne grise sous un lien du menu (décision 2026-11-28-menu-profil-ligne).
        // La deuxième ligne des liens de « Confidentialité » (décision 2026-11-30-confidentialite-sans-icones).
        'privacyLines' => [
            'reportsPending' => ':count in Bearbeitung',
            'reportsHandled' => ':count bearbeitet',
            'personalData' => 'Kopie per E-Mail erhalten',
            'legal' => 'Version :version',
            'deleteAccount' => 'Endgültig nach :days Tagen',
        ],
        'notProvided' => 'Nicht angegeben',
        'emailNotVerified' => 'nicht bestätigt',
        'phoneNotVerified' => 'nicht bestätigt',
        // Une pièce d'identité en attente de validation (décision 2026-11-29-identite-non-verifiee-dans-le-menu).
        'identityNotVerified' => 'nicht bestätigt',
        'notifications' => 'Benachrichtigungen',
        'residence' => 'Wohnadresse',
        'emergencyContact' => 'Notfallkontakt',
        'passwordSaved' => 'Passwort geändert.',
        'addEmail' => 'E-Mail-Adresse hinzufügen',
        'changeEmail' => 'E-Mail-Adresse ändern',
        'addPhone' => 'Telefonnummer hinzufügen',
        'changePhone' => 'Telefonnummer ändern',
        'emailSaved' => 'E-Mail-Adresse gespeichert.',
        'phoneSaved' => 'Telefonnummer gespeichert.',
        'profileVisibility' => 'Sichtbarkeit',
        'personalData' => 'Meine Daten',
        'deleteAccount' => 'Mein Konto löschen',
        'legal' => 'Bedingungen und Datenschutz',
        'signOut' => 'Abmelden',
        'title' => 'Profil',
        'saved' => 'Änderungen gespeichert.',
    ],
    'avatar' => [
        'label' => 'Profilfoto',
        'change' => 'Foto ändern',
        'choose' => 'Foto auswählen',
        'remove' => 'Foto entfernen',
        'cancel' => 'Abbrechen',
        'uploading' => 'Foto wird hochgeladen…',
    ],
];
