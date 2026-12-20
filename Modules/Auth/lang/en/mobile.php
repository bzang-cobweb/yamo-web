<?php

// Textes de l'interface de l'app mobile, servis par GET /api/v1/messages
// (App\Support\MobileMessages). Variables au format :name.

return [
    'tabs' => [
        'home' => 'Home',
        // L'onglet de recherche des offres (décision 2026-11-23-onglet-recherche).
        'search' => 'Search',
        // L'onglet à l'icône du logo : réservations, favoris, offres, partenaires (demande du 2026-12-01).
        'space' => 'My space',
        'profile' => 'Profile',
    ],
    'auth' => [
        'createAccount' => 'Create an account',
        'codeSent' => 'Code sent to :destination.',
        'resend' => 'Resend the code',
        'resent' => 'New code sent.',
        'accountDeleted' => 'Your account has been deleted.',
        'restoreTitle' => 'Recover my account',
        'restoreMessage' => 'Your account will be permanently deleted on :date. Do you want to recover it?',
        'restoreConfirm' => 'Recover my account',
        'restoreCancel' => 'Cancel',
        'accountRestored' => 'Your account has been recovered.',
        'previousStep' => 'Previous step',
        'signIn' => 'Sign in',
        'signInOrUp' => 'Sign in or sign up',
        'registerIntro' => 'No account with this identifier yet: create one in a few words.',
        // Le titre du panneau de connexion selon l'étape (décision 2026-11-28-formulaire-sans-bouton).
        'panel' => [
            'signIn' => 'Sign in',
            'signUp' => 'Sign up',
        ],
        'guest' => [
            'notifications' => 'Sign in to follow your bookings, bookings and messages.',
            'notificationsSubtitle' => 'Your bookings and messages arrive here.',
            'profile' => 'Sign in to manage your bookings and your offers.',
            'profileSubtitle' => 'Sign in or create your account.',
        ],
        // Le panneau « Se connecter ou s'inscrire » (décision 2026-11-28-connexion-panneau).
        'welcomeBack' => 'Welcome back, :name',
        'welcomeNote' => [
            'email' => 'We will email you a code to sign you in.',
            'sms' => 'We will text you a code to sign you in.',
        ],
        'notYou' => 'Not you?',
        'codeSentTo' => 'We sent a code to :destination.',
        'didntGetIt' => 'Didn\'t get it?',
        'sendNewCode' => 'Send a new code',
        // Le titre de la page du code du profil (décision 2026-11-28-profil-pages).
        'confirmationCode' => 'Confirmation code',
        'tryAnotherWay' => 'Try another way',
        // Inscription d'un identifiant connu ; mot de passe changé (décision 2026-11-30-connexion-et-inscription-separees).
        'accountExists' => 'An account already exists with this email or phone number. Sign in with your password.',
        'passwordChanged' => 'Your password has been changed. Sign in with the new one.',
        'forgotPassword' => 'Forgot your password?',
    ],
    'profile' => [
        'personalInfo' => 'Personal information',
        'details' => 'My details',
        'privacy' => 'Privacy',
        'reports' => 'My reports',
        'blockedMembers' => 'Blocked members',
        'identity' => 'Identification',
        'password' => 'Password',
        'preferences' => 'Preferences',
        'addresses' => 'My addresses',
        'phone' => 'Phone number',
        'extraPhones' => 'Additional numbers',
        'email' => 'Email address',
        'preferredName' => 'Username',
        // La ligne grise sous un lien du menu (décision 2026-11-28-menu-profil-ligne).
        // La deuxième ligne des liens de « Confidentialité » (décision 2026-11-30-confidentialite-sans-icones).
        'privacyLines' => [
            'reportsPending' => ':count in progress',
            'reportsHandled' => ':count reviewed',
            'personalData' => 'Get a copy by email',
            'legal' => 'Version :version',
            'deleteAccount' => 'Permanently after :days days',
        ],
        'notProvided' => 'Not provided',
        'emailNotVerified' => 'not verified',
        'phoneNotVerified' => 'not verified',
        // Une pièce d'identité en attente de validation (décision 2026-11-29-identite-non-verifiee-dans-le-menu).
        'identityNotVerified' => 'not verified',
        'notifications' => 'Notifications',
        'residence' => 'Residential address',
        'emergencyContact' => 'Emergency contact',
        'passwordSaved' => 'Password changed.',
        'addEmail' => 'Add an email address',
        'changeEmail' => 'Change email address',
        'addPhone' => 'Add a phone number',
        'changePhone' => 'Change phone number',
        'emailSaved' => 'Email address saved.',
        'phoneSaved' => 'Phone number saved.',
        'profileVisibility' => 'Visibility',
        'personalData' => 'My data',
        'deleteAccount' => 'Delete my account',
        'legal' => 'Terms and privacy',
        'signOut' => 'Sign out',
        'title' => 'Profile',
        'saved' => 'Changes saved.',
    ],
    'avatar' => [
        'label' => 'Profile photo',
        'change' => 'Change photo',
        'choose' => 'Choose a photo',
        'remove' => 'Remove photo',
        'cancel' => 'Cancel',
        'uploading' => 'Uploading photo…',
    ],
];
