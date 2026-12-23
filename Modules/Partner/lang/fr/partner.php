<?php

// Le module Partner : les partenaires de l'accueil (décision 2026-11-23-module-partenaires).

return [
    'singular' => 'Partenaire',
    'plural' => 'Partenaires',
    'sections' => [
        'identity' => 'Partenaire',
        'content' => 'Ce que montre l\'app',
        'campaign' => 'Campagne',
        'contact' => 'Contact',
        'stats' => 'Statistiques',
    ],
    // Décision 2026-11-24-partenaires-statuts.
    'statuses' => [
        'pending' => 'En validation',
        'awaiting_payment' => 'En attente de paiement',
        'published' => 'Validé',
        'rejected' => 'Refusé',
    ],
    'fields' => [
        'slogan' => 'Slogan',
        'status' => 'Statut',
        'user' => 'Compte',
        'is_admin' => 'Administrateur',
        'is_member' => 'Membre',
        'make_admin' => 'Faire administrateur',
        'remove_admin' => "Retirer l'administration",
        'proposed' => "Proposé depuis l'app",
        'name' => 'Nom',
        'country' => 'Pays',
        'logo' => 'Logo',
        // L'aide du champ logo : la conversion `list` en minimum (décisions 2026-11-24-logo-taille-minimale et 2026-11-24-partenaire-logo-original).
        'logo_help' => 'Logo carré, au moins :pixels × :pixels px.',
        'description' => 'Description',
        'website' => 'Lien',
        'cta_label' => 'Libellé du bouton',
        'published' => 'Publié',
        'starts_at' => 'Début',
        'expires_at' => 'Expire le',
        'featured_until' => "En vedette jusqu'au",
        'contact_email' => 'E-mail de contact',
        'contact_phone' => 'Téléphone de contact',
        'views_count' => 'Vues',
        'clicks_count' => 'Clics',
    ],
    // « Mes partenaires » dans l'app (décision 2026-11-24-partenaires-par-les-membres).
    // La page d'un partenaire pour ses comptes rattachés (décision 2026-12-05-page-partenaire).
    'space' => [
        // Dans le menu ⋮ de ses fils (décision 2026-12-18-fil-voir-le-partenaire).
        'view' => 'Voir le partenaire',
        'information' => 'Informations',
        // Le menu ⋮ de la page du partenaire (décision 2026-12-05-page-partenaire-menu).
        'public' => 'Voir la page publique',
        // Le bouton du bas de la page du partenaire (décision 2026-12-05-page-partenaire-prolonger-texte).
        'extend' => 'Prolonger l\'abonnement',
        // Le même bouton, jamais affiché encore (décision 2026-12-05-choisir-un-abonnement).
        'choose' => 'Choisir un abonnement',
        'no_subscription' => 'Aucun abonnement pour l\'instant',
        'information_description' => 'Présentation, contact et logo',
        // « Non renseigné » si vide (« logo 2ème ligne non renseigné si vide »).
        'no_logo' => 'Non renseigné',
        // Le fil du partenaire, nommé d'après sa validation (décision 2026-12-05-lien-validation).
        'validation' => 'Validation',
    ],
    'member' => [
        // Sous le nom, dans le panneau d'un membre : son arrivée dans le partenaire (décision 2026-12-05-avatar-sous-titre).
        'since' => 'Depuis le :date',
        // La barre fixe de « Partenaires » et « Mes partenaires » (décision 2026-11-24-devenir-partenaire).
        'become' => 'Devenir partenaire',
        // Le bouton de « Mes partenaires » (décision 2026-11-27-mes-partenaires-ajouter).
        'add' => 'Ajouter un partenaire',
        // Le bouton du champ logo (décision 2026-11-24-champ-fichier-libelle-ajout).
        'add_logo' => 'Ajouter un logo',
        // Les étapes du formulaire de l'app (décision 2026-11-24-etape-presentation).
        'steps' => [
            'presentation' => 'Présentation',
        ],
        'group' => 'Espace partenaire',
        'count' => '{0} Aucun partenaire|{1} :count partenaire|[2,*] :count partenaires',
        // Le nombre de vues, sur les cartes du propriétaire (décision 2026-11-25-compteurs-annonces).
        'views' => '{0} 0 vue|{1} :count vue|[2,*] :count vues',
        // Le nombre de clics, pour ses comptes (décision 2026-11-27-fiche-statistiques).
        'clicks' => '{0} 0 clic|{1} :count clic|[2,*] :count clics',
        'mine' => 'Mes partenaires',
        'add' => 'Ajouter un partenaire',
        // Le menu ⋮ de « Mes partenaires » (décision 2026-12-03-mes-partenaires-ajouter-en-menu).
        'add_menu' => 'Ajouter',
        'edit' => 'Modifier le partenaire',
        // Ses messages non lus, sur sa carte de « Mes partenaires » (décision 2026-12-03-mes-partenaires-non-lus).
        'unread' => '{1} :count message non lu|[2,*] :count messages non lus',
        'submit' => 'Envoyer pour validation',
        'save' => 'Enregistrer',
        'submitted' => "Partenaire envoyé : l'équipe le valide avant de le publier.",
        'saved' => "Partenaire enregistré : l'équipe le valide de nouveau avant de le publier.",
        // La note du formulaire, à la création seulement (décision 2026-11-24-partenaire-note-creation).
        'review_notice' => "Nous allons d'abord valider vos données avant d'afficher ce partenaire sur l'application.",
        // La note du formulaire à la modification, selon le statut (décision 2026-11-24-partenaire-attente-paiement).
        'edit_notice' => [
            'pending' => "Ce partenaire est encore en cours de validation et n'est pas affiché sur l'application.",
            'rejected' => "Ce partenaire a été refusé et n'est pas affiché sur l'application.",
            'awaiting_payment' => "Ce partenaire est en attente de paiement et n'est pas affiché sur l'application.",
            'shown' => "Ce partenaire est affiché sur l'application.",
            'shown_until' => "Ce partenaire est affiché sur l'application jusqu'au :date.",
        ],
        'cta_help' => 'Le texte du bouton qui mène à votre lien. Vide : « Visiter le site ».',
        'empty' => "Aucun partenaire pour l'instant.",
        'remove' => 'Supprimer',
        // Le menu ⋮ de « Mes partenaires » : la page de son fil de notifications (décision 2026-11-27-mes-partenaires-historique).
        // Le panneau « Membres » d'une notification de partenaire (décision 2026-11-27-partenaire-membres).
        // Le panneau d'un membre, formulaire servi (décision 2026-12-05-membre-formulaire-servi).
        'make_admin' => 'Attribuer rôle administrateur',
        'unmake_admin' => 'Retirer rôle administrateur',
        'admin_made' => 'Administrateur ajouté.',
        'admin_unmade' => 'Administrateur retiré.',
        'members' => 'Membres',
        'members_count' => '{0} Aucun membre|{1} :count membre|[2,*] :count membres',
        // Le menu d'une carte de « Mes partenaires » (décision 2026-11-27-mes-partenaires-statistiques).
        'statistics' => 'Statistiques',
        // Changer son propre rôle d'administrateur (décision 2026-11-27-membre-administrateur).
        'own_admin' => "Vous ne pouvez pas changer votre propre rôle d'administrateur.",
        // Se retirer soi-même (décision 2026-11-27-membre-retirer).
        'own_remove' => 'Vous ne pouvez pas vous retirer vous-même.',
        // « Supprimer » de sa page, un formulaire en panneau (décision 2026-12-16-supprimer-partenaire-dans-le-contenu).
        'remove_title' => 'Supprimer le partenaire',
        'remove_text' => 'Sa page, ses statistiques et ses membres disparaîtront pour tout le monde. Seul le support pourra le restaurer.',
        'removed' => 'Partenaire supprimé.',
        // « Quitter » sa page, sauf le dernier administrateur (décision 2026-12-17-quitter-le-partenaire).
        'leave' => 'Quitter',
        'leave_title' => 'Quitter le partenaire',
        'leave_text' => 'Vous ne verrez plus sa page, ses membres ni ses messages. Pour revenir, un administrateur devra vous inviter.',
        'leave_last_admin' => 'Vous êtes son dernier administrateur : nommez d\'abord un autre administrateur dans « Membres », ou supprimez le partenaire.',
        'left' => 'Vous avez quitté le partenaire.',
        'status' => [
            'shown' => 'Affiché',
            'shown_until' => 'Expire le :date',
            'expires_today' => "Expire aujourd'hui",
            'expires_tomorrow' => 'Expire demain',
            'expires_in' => 'Expire dans :count jours',
            'hidden' => 'Pas affiché',
            'shown_from' => 'Affiché à partir du :date',
            'expired_on' => 'Expiré le :date',
        ],
    ],
    // Les comptes qui administrent un partenaire, au back-office.
    'admins' => 'Administrateurs',
    // « Valider » au back-office (décision 2026-11-24-partenaires-validation-back-office).
    'validate' => [
        'label' => 'Valider',
        'heading' => 'Valider ce partenaire ?',
        'description' => 'Il passe en « Publié » et ses comptes sont prévenus.',
        'done' => 'Partenaire accepté.',
    ],
    // Un changement de statut, aux comptes du partenaire (décision 2026-11-24-partenaires-notifications).
    // Écrire aux autres membres d'un partenaire, dans son fil (décision 2026-11-27-partenaire-messages).
    'message' => [
        // Le titre de la notification et son étape dans le fil, comme « Partenaire modifié » (décision 2026-11-27-partenaire-message-etape).
        'title' => 'Partenaire message',
        'write' => 'Écrire',
        'field' => 'Message',
        'placeholder' => 'Votre message',
        'submit' => 'Envoyer',
        'sent' => 'Message envoyé.',
        'subject' => 'Nouveau message au sujet de « :partner »',
        'intro' => ':name a écrit au sujet de « :partner » :',
        'open_app' => "Répondez depuis l'application :app.",
        'sms' => ":app : :name a écrit au sujet de « :partner ». Ouvrez l'application pour lire le message.",
    ],
    'notify' => [
        // Les champs changés d'une modification (décision 2026-11-26-partenaire-modifications).
        'changes' => ['line' => ':field : :value', 'empty' => '(vide)', 'before' => ':field (avant)', 'after' => ':field (après)', 'at' => 'Dernière modification', 'by' => 'Modifié par', 'menu' => 'Historique', 'none' => 'Aucune modification enregistrée.'],
        // La liste « Notifications » : le type « Partenaire », puis un type par statut, ses statuts dans le filtre « Statut » (décision 2026-11-24-notifications-types-groupes-statut).
        'filter_type' => 'Partenaire',
        'greeting' => 'Bonjour :name,',
        'salutation' => "L'équipe :app",
        'title' => [
            'pending' => 'Partenaire en validation',
            'awaiting_payment' => 'Partenaire en attente de paiement',
            'published' => 'Partenaire accepté',
            'rejected' => 'Partenaire refusé',
        ],
        'body' => [
            'pending' => "Votre partenaire « :name » est en validation par l'équipe.",
            'awaiting_payment' => 'Votre partenaire « :name » est en attente de paiement.',
            'published' => "Votre partenaire « :name » a été accepté par l'équipe.",
            'rejected' => "Votre partenaire « :name » a été refusé par l'équipe.",
        ],
        // Ajouté ou modifié depuis l'app, en validation (décision 2026-11-24-partenaires-validation-notifications).
        // Ajouté ou modifié au back-office, aux administrateurs du partenaire (décision 2026-11-24-partenaire-demandes).
        'team' => [
            'created' => "Votre partenaire « :name » a été ajouté par l'équipe.",
            'updated' => "Votre partenaire « :name » a été modifié par l'équipe.",
        ],
        'submitted' => [
            'title' => ['created' => 'Partenaire ajouté', 'updated' => 'Partenaire modifié'],
            'own' => [
                'created' => "Votre partenaire « :name » est en validation : l'équipe le vérifie avant de l'afficher.",
                'updated' => 'Votre partenaire « :name » a été modifié.',
            ],
            'others' => [
                'created' => '« :name » a été ajouté par :actor ; il est en validation.',
                // Pour les destinataires : le partenaire, sans qui l'a modifié, nommé au-dessus sur la carte (décision
                // 2026-11-26-partenaire-modifie-destinataires).
                'updated' => 'Le partenaire « :name » a été modifié.',
            ],
        ],
    ],
    // La langue de saisie à la modification (décision 2026-11-24-mes-partenaires-cartes).
    'content_locale' => [
        'step' => 'Langue',
        'label' => 'Langue de saisie',
        'help' => 'Dans quelle langue modifiez-vous ce partenaire ? Une langue à traduire est pré-remplie avec un texte existant.',
        'translated' => 'traduite',
        'to_translate' => 'à traduire',
    ],
    // Le rattrapage des fils (décision 2026-12-03-partenaire-fil-des-le-depart).
    'start_threads' => [
        'done' => '{0} Aucun fil ouvert.|{1} :count fil ouvert.|[2,*] :count fils ouverts.',
    ],
    // Les invitations à rejoindre un partenaire (décision 2026-12-05-invitations-partenaire).
    'invitation' => [
        'title' => 'Invitation',
        // Le titre de sa carte dans « Notifications », comme « Partenaire accepté » (demande du 2026-12-05).
        'card_title' => 'Partenaire invitation',
        // Sous « Mes partenaires », dans « Mon espace » (décision 2026-12-05-invitations-en-attente-mes-partenaires).
        'received_count' => '{1} :count invitation reçue|[2,*] :count invitations reçues',
        // Les invitations reçues par le compte, à part de celles envoyées par un partenaire (« Invitations en attente »,
        // décision 2026-12-13-invitations-recues).
        'received' => 'Invitations reçues',
        'received_none' => 'Aucune invitation reçue.',
        // La recherche d'« Invitations reçues » (décision 2026-12-14-invitations-recues-liste).
        'received_search' => 'Rechercher un partenaire',
        // Un invité a accepté : ses administrateurs sont prévenus (décision 2026-12-05-invitation-acceptee-administrateurs).
        'joined_title' => 'Nouveau membre',
        'joined_body' => ':name a rejoint « :partner ».',
        'joined_body_by' => ':name a rejoint « :partner » sur invitation de :inviter.',
        'joined_subject' => ':name a rejoint « :partner » sur :app',
        'joined_sms' => ':app : :name a rejoint « :partner ».',
        // Un invité a refusé, signalé comme une acceptation (décision 2026-12-13-invitation-refusee-signalee).
        'declined_title' => 'Invitation refusée',
        'declined_body' => ':name a refusé de rejoindre « :partner ».',
        'declined_subject' => ':name a refusé de rejoindre « :partner » sur :app',
        'declined_sms' => ':app : :name a refusé de rejoindre « :partner ».',
        'body' => 'Vous êtes invité·e à rejoindre le partenaire « :partner ».',
        'subject' => 'Invitation à rejoindre « :partner » sur :app',
        'greeting' => 'Bonjour,',
        'open_app' => "Ouvrez :app pour accepter ou refuser l'invitation, valable :days jours.",
        'sign_up' => "Inscrivez-vous ou connectez-vous dans l'application :app avec cette adresse ou ce numéro : l'invitation vous y attend :days jours.",
        'sms' => ':app : vous êtes invité à rejoindre « :partner ». Ouvrez l\'app pour répondre.',
        'sms_sign_up' => ':app : vous êtes invité à rejoindre « :partner ». Inscrivez-vous ou connectez-vous dans l\'app avec ce numéro pour répondre.',
        'invalid_phone' => "Ce numéro n'est pas valide.",
        'closed' => "Cette invitation n'attend plus de réponse.",
        'statuses' => ['pending' => 'En attente', 'accepted' => 'Acceptée', 'declined' => 'Refusée', 'cancelled' => 'Annulée', 'expired' => 'Expirée'],
        'invite' => 'Inviter un membre',
        'invite_description' => 'La personne recevra une invitation à rejoindre « :partner », valable :days jours. Son nom ne vous sera montré que si elle accepte.',
        'send' => "Envoyer l'invitation",
        'sent' => 'Invitation envoyée.',
        'accept' => 'Accepter',
        'decline' => 'Refuser',
        'accept_title' => "Accepter l'invitation",
        // Le titre du panneau d'une invitation reçue (décision 2026-12-13-invitation-recue-formulaire).
        'join_title' => 'Invitation reçue',
        'decline_title' => "Refuser l'invitation",
        'accept_description' => 'En acceptant de devenir membre, vous lirez ses messages et ses membres verront votre nom, votre e-mail et votre téléphone.',
        'decline_description' => "L'invitation sera refusée ; vous ne rejoindrez pas ce partenaire.",
        'accept_done' => 'Vous êtes membre.',
        'decline_done' => 'Invitation refusée.',
        'contact' => 'Contact',
        'expires' => 'Expire le',
        'expires_on' => 'Expire le :date',
        // Sous le contact d'une invitation en attente (décision 2026-12-13-invitation-invitee-par).
        'invited_by' => 'Invitée par :name',
        // La recherche d'« Invitations en attente » (décision 2026-12-13-invitations-recherche).
        'search' => 'Rechercher un e-mail ou un téléphone',
        // En tête d'« Invitations en attente » (décision 2026-12-13-invitations-nombre).
        'pending_heading' => '{1} :count invitation en attente|[2,*] :count invitations en attente',
        // Sur la deuxième ligne de « Membres » : « 3 membres · 1 en attente » (décision 2026-12-17-membres-ligne-en-attente).
        'pending_short' => ':count en attente',
        // La deuxième ligne du bloc « Invitations en attente », sans invitation (décision 2026-12-14-bloc-invitations).
        'none_short' => 'Aucune invitation en attente',
        // `partner:purge-invitations` (décision 2026-12-14-purge-invitations).
        'purged' => '{0} Aucune invitation expirée.|{1} :count invitation expirée supprimée.|[2,*] :count invitations expirées supprimées.',
        'pending' => 'Invitations en attente',
        'pending_one' => 'Invitation en attente',
        'none' => 'Aucune invitation en attente.',
        'cancel' => "Annuler l'invitation",
        'cancel_confirm' => "Annuler cette invitation ? La personne ne pourra plus l'accepter.",
        // Le panneau « Annuler l'invitation » (décision 2026-12-17-annuler-invitation-en-panneau).
        'cancel_text' => "La personne ne pourra plus l'accepter. Vous pourrez l'inviter à nouveau.",
        'cancelled' => 'Invitation annulée.',
    ],
    // Les messages de la validation au back-office (« pareil pour tous les autres comme validation partenaire »).
    'team_messages' => [
        'list' => 'Messages',
        'none' => 'Aucun message.',
        'reply' => 'Répondre',
        'reply_field' => 'Votre réponse',
        'reply_help' => 'Envoyée aux membres du partenaire, signée « Stay ».',
        'replied' => 'Réponse envoyée.',
    ],
];
