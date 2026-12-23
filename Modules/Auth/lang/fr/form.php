<?php

return [
    // Conditions d'utilisation et politique de confidentialité (décision 2026-11-29-consentements).
    'legal' => [
        'accepted' => 'Version :version, acceptée le :date.',
        'version' => 'Version :version.',
    ],
    'save' => 'Enregistrer',
    // Le bouton des formulaires du profil simplifiés (décision 2026-11-28-formulaires-profil-simplifies).
    'confirm' => 'Confirmer',
    // Se connecter : identifiant et mot de passe ; s'inscrire : identifiant, puis code (décision
    // 2026-11-30-connexion-et-inscription-separees).
    'login' => [
        'title' => 'Se connecter',
        'submit' => 'Se connecter',
        'failed' => 'Identifiant ou mot de passe incorrect.',
    ],
    'register_start' => [
        'submit' => 'Continuer',
        'has_account' => 'Déjà un compte ?',
    ],
    'register' => [
        'title' => 'Entrez vos informations',
        // L'acceptation des conditions (décision 2026-11-29-consentements).
        'accept_terms' => "J'accepte les conditions d'utilisation et la politique de confidentialité",
        'submit' => 'Créer mon compte',
        'contact_help' => 'Un e-mail, un téléphone ou les deux : un code de vérification part vers chacun.',
        'steps' => [
            'identity' => 'Vous',
            'contact' => 'Vous joindre',
            'password' => 'Mot de passe',
        ],
    ],
    'code' => [
        'label' => 'Code reçu',
        'title' => 'Saisir le code',
        // L'étape du code (décision 2026-11-28-formulaire-sans-bouton) : titre de la connexion, destination en sous-titre.
        'confirm_title' => "Confirmez qu'il s'agit bien de vous",
        'sent_email' => 'Nous avons envoyé un code à :destination.',
        'sent_sms' => 'Nous avons envoyé un SMS au :destination.',
        // Les deux codes d'un changement d'e-mail ou de numéro (décision 2026-11-29-sous-titres-des-codes).
        'current_sms' => 'Saisir le code de confirmation envoyé par SMS au numéro actuel :destination',
        'current_email' => "Saisir le code de confirmation envoyé à l'adresse e-mail actuelle :destination",
        'new_phone' => 'Saisir le code de confirmation envoyé par SMS au nouveau numéro :destination',
        'new_email' => 'Saisir le code de confirmation envoyé à la nouvelle adresse e-mail :destination',
        'submit' => 'Valider',
        'send' => 'Envoyer le code',
    ],
    // Le sous-titre des formulaires « Adresse e-mail » et « Numéro de téléphone » : où part le premier code (décision
    // 2026-11-29-sous-titres-des-codes).
    'proof' => [
        'sms' => 'Un code de confirmation sera envoyé par SMS au numéro actuel :destination',
        'email' => "Un code de confirmation sera envoyé à l'adresse e-mail actuelle :destination",
    ],
    'email' => [
        'add' => 'Ajouter une adresse e-mail',
        'change' => "Changer d'adresse e-mail",
        // Vérifier l'adresse actuelle (décision 2026-11-27-verifier-email-telephone).
        'verify_link' => 'Vérifier mon adresse',
        'verify_title' => 'Vérifier mon adresse e-mail',
        'verify_subtitle' => 'Un code va être envoyé à cette adresse.',
        'verified' => 'Adresse e-mail vérifiée.',
        'not_verified' => 'Cette adresse n\'est pas encore vérifiée.',
        // Le formulaire simplifié (décision 2026-11-28-formulaires-profil-simplifies).
        // L'ancienne adresse reçoit aussi un e-mail (décision 2026-11-29-changement-email-securise).
        'not_verified_notice' => "Cette adresse e-mail n'est pas encore vérifiée.",
        'help' => 'Un e-mail vous sera envoyé à cette adresse.',
    ],
    // « Prénom d'usage » (décision 2026-11-29-prenom-d-usage-sous-titre).
    'preferred_name' => [
        'subtitle' => "C'est ainsi que votre nom apparaîtra aux annonceurs et aux voyageurs.",
    ],
    'phone' => [
        'add' => 'Ajouter un numéro',
        'change' => 'Changer de numéro',
        'verify_link' => 'Renvoyer le code',
        'verify_title' => 'Vérifier mon numéro',
        'verify_subtitle' => 'Un code va être envoyé par SMS à ce numéro.',
        'verified' => 'Numéro vérifié.',
        'not_verified' => 'Ce numéro n\'est pas encore vérifié.',
        // Le formulaire du numéro principal (décision 2026-11-29-numero-et-numeros-supplementaires).
        'not_verified_notice' => "Ce numéro n'est pas encore vérifié.",
    ],
    'password_forgot' => [
        'title' => 'Mot de passe oublié',
        'subtitle' => 'Saisissez l\'e-mail ou le téléphone de votre compte : un code vous sera envoyé.',
        'subtitle_email' => 'Saisissez l\'e-mail de votre compte : un code vous sera envoyé.',
        'subtitle_phone' => 'Saisissez le téléphone de votre compte : un code vous sera envoyé.',
    ],
    'password_reset' => [
        'title' => 'Nouveau mot de passe',
        'submit' => 'Changer le mot de passe',
    ],
    // L'étape du mot de passe, après le code (décision 2026-11-28-connexion-panneau).
    'session' => [
        'new_password' => [
            'title' => 'Choisissez votre mot de passe',
            'submit' => 'Continuer',
        ],
        'password_missing' => 'Choisissez d\'abord un mot de passe.',
    ],
    'personal' => [
        'title' => 'Informations personnelles',
    ],
    'password' => [
        'page_title' => 'Mot de passe',
        'title' => 'Changer le mot de passe',
        'create_title' => 'Créer un mot de passe',
        'submit' => 'Changer le mot de passe',
        'help' => '8 caractères au moins.',
    ],
    'preferences' => [
        'title' => 'Préférences',
        'locale_help' => "Langue de l'application.",
        // L'apparence de l'app (décision 2026-11-30-preference-apparence).
        'appearance' => 'Apparence',
        'appearances' => [
            'system' => 'Comme le téléphone',
            'light' => 'Claire',
            'dark' => 'Sombre',
        ],
    ],
    'delete_account' => [
        'title' => 'Supprimer mon compte',
        'warning' => "Votre compte sera désactivé et vos appareils déconnectés. Dans :days jours, vos données personnelles et vos photos seront supprimées définitivement ; d'ici là, reconnectez-vous pour récupérer votre compte. Votre nom d'utilisateur restera affiché sur vos messages, vos avis et vos réservations.",
        // Ce que deviennent ses réservations (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        'cancelled' => "{1} Votre réservation à venir sera annulée pour de bon et l'autre membre sera prévenu.|[2,*] Vos :count réservations à venir seront annulées pour de bon et les autres membres seront prévenus.",
        'kept' => "{1} Votre séjour en cours continue : l'autre membre garde votre téléphone jusqu'à la fin.|[2,*] Vos :count séjours en cours continuent : les autres membres gardent votre téléphone jusqu'à la fin.",
        'kept_visits' => "{1} Votre visite d'aujourd'hui est maintenue : l'autre membre garde votre téléphone jusqu'à ce soir.|[2,*] Vos :count visites d'aujourd'hui sont maintenues : les autres membres gardent votre téléphone jusqu'à ce soir.",
        'why' => 'Dites-nous pourquoi vous partez : un code vous sera ensuite envoyé pour confirmer.',
        'reason' => 'Pourquoi partez-vous ?',
        'reason_help' => 'Votre réponse est lue par notre équipe et nous aide à améliorer :app.',
        'no_destination' => 'Ajoutez une adresse e-mail ou un numéro pour recevoir le code de confirmation.',
        'submit' => 'Supprimer mon compte',
        'last_super_admin' => 'Vous êtes le dernier super administrateur : nommez-en un autre avant de supprimer votre compte.',
        'emptied' => ':count compte(s) vidé(s).',
    ],

    // Âge minimum (décision 2026-11-19-age-minimum).
    'birth_date' => [
        'too_young' => 'Vous devez avoir au moins :age ans.',
        'help' => 'Au moins :age ans.',
    ],
];
