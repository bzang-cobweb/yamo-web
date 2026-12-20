<?php

// Textes de l'interface de l'app mobile, servis par GET /api/v1/messages
// (App\Support\MobileMessages). Variables au format :name.

return [
    'tabs' => [
        'home' => 'Accueil',
        // L'onglet de recherche des annonces (décision 2026-11-23-onglet-recherche).
        'search' => 'Recherche',
        // L'onglet à l'icône du logo : réservations, favoris, annonces, partenaires (demande du 2026-12-01).
        'space' => 'Mon espace',
        'profile' => 'Profil',
    ],
    'auth' => [
        'createAccount' => 'Créer un compte',
        'codeSent' => 'Code envoyé à :destination.',
        'resend' => 'Renvoyer le code',
        'resent' => 'Nouveau code envoyé.',
        'accountDeleted' => 'Votre compte a été supprimé.',
        'restoreTitle' => 'Récupérer mon compte',
        'restoreMessage' => 'Votre compte sera supprimé définitivement le :date. Voulez-vous le récupérer ?',
        'restoreConfirm' => 'Récupérer mon compte',
        'restoreCancel' => 'Annuler',
        'accountRestored' => 'Votre compte a été récupéré.',
        'previousStep' => 'Étape précédente',
        'signIn' => 'Se connecter',
        'signInOrUp' => "Se connecter ou s'inscrire",
        'registerIntro' => 'Pas encore de compte avec cet identifiant : créez-le en quelques mots.',
        // Le titre du panneau de connexion selon l'étape (décision 2026-11-28-formulaire-sans-bouton).
        'panel' => [
            'signIn' => 'Se connecter',
            'signUp' => "S'inscrire",
        ],
        'guest' => [
            'notifications' => 'Connectez-vous pour suivre vos réservations et vos messages.',
            'notificationsSubtitle' => 'Vos réservations et vos messages arrivent ici.',
            'profile' => 'Connectez-vous pour gérer vos réservations et vos annonces.',
            'profileSubtitle' => 'Connectez-vous ou créez votre compte.',
        ],
        // Le panneau « Se connecter ou s'inscrire » (décision 2026-11-28-connexion-panneau).
        'welcomeBack' => 'Bon retour, :name',
        'welcomeNote' => [
            'email' => 'Nous allons vous envoyer un code par e-mail pour vous connecter.',
            'sms' => 'Nous allons vous envoyer un code par SMS pour vous connecter.',
        ],
        'notYou' => 'Ce n\'est pas vous ?',
        'codeSentTo' => 'Nous avons envoyé un code à :destination.',
        'didntGetIt' => 'Vous ne l\'avez pas reçu ?',
        'sendNewCode' => 'Envoyer un nouveau code',
        // Le titre de la page du code du profil (décision 2026-11-28-profil-pages).
        'confirmationCode' => 'Code de confirmation',
        'tryAnotherWay' => 'Essayez autrement',
        // Inscription d'un identifiant connu ; mot de passe changé (décision 2026-11-30-connexion-et-inscription-separees).
        'accountExists' => 'Un compte existe déjà avec cet identifiant. Connectez-vous avec votre mot de passe.',
        'passwordChanged' => 'Votre mot de passe a été modifié. Connectez-vous avec le nouveau.',
        'forgotPassword' => 'Mot de passe oublié ?',
    ],
    'profile' => [
        'personalInfo' => 'Informations personnelles',
        'details' => 'Mes informations',
        'privacy' => 'Confidentialité',
        'reports' => 'Mes signalements',
        'blockedMembers' => 'Membres bloqués',
        'identity' => 'Identification',
        'password' => 'Mot de passe',
        'preferences' => 'Préférences',
        'addresses' => 'Mes adresses',
        'phone' => 'Numéro de téléphone',
        'extraPhones' => 'Numéros supplémentaires',
        'email' => 'Adresse e-mail',
        'preferredName' => "Nom d'utilisateur",
        // La ligne grise sous un lien du menu (décision 2026-11-28-menu-profil-ligne).
        // La deuxième ligne des liens de « Confidentialité » (décision 2026-11-30-confidentialite-sans-icones).
        'privacyLines' => [
            'reportsPending' => '{1} :count en cours|[2,*] :count en cours',
            'reportsHandled' => '{1} :count traité|[2,*] :count traités',
            'personalData' => 'Recevoir une copie par e-mail',
            'legal' => 'Version :version',
            'deleteAccount' => 'Définitivement après :days jours',
        ],
        'notProvided' => 'Non renseigné',
        'emailNotVerified' => 'non vérifiée',
        'phoneNotVerified' => 'non vérifié',
        // Une pièce d'identité en attente de validation (décision 2026-11-29-identite-non-verifiee-dans-le-menu).
        'identityNotVerified' => 'non vérifié',
        'notifications' => 'Notifications',
        'residence' => 'Adresse de résidence',
        'emergencyContact' => "Contact d'urgence",
        'passwordSaved' => 'Mot de passe modifié.',
        'addEmail' => 'Ajouter une adresse e-mail',
        'changeEmail' => "Changer d'adresse e-mail",
        'addPhone' => 'Ajouter un numéro',
        'changePhone' => 'Changer de numéro',
        'emailSaved' => 'Adresse e-mail enregistrée.',
        'phoneSaved' => 'Numéro enregistré.',
        'profileVisibility' => 'Visibilité',
        'personalData' => 'Mes données',
        'deleteAccount' => 'Supprimer mon compte',
        'legal' => 'Conditions et confidentialité',
        'signOut' => 'Se déconnecter',
        'title' => 'Profil',
        'saved' => 'Modifications enregistrées.',
    ],
    'avatar' => [
        'label' => 'Photo de profil',
        'change' => 'Modifier la photo',
        'choose' => 'Choisir une photo',
        'remove' => 'Retirer la photo',
        'cancel' => 'Annuler',
        'uploading' => 'Envoi de la photo…',
    ],
];
