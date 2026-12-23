<?php

// Le module Partner : les partenaires de l'accueil (décision 2026-11-23-module-partenaires).

return [
    'singular' => 'Partner',
    'plural' => 'Partners',
    'sections' => [
        'identity' => 'Partner',
        'content' => 'What the app shows',
        'campaign' => 'Campaign',
        'contact' => 'Contact',
        'stats' => 'Statistics',
    ],
    // Décision 2026-11-24-partenaires-statuts.
    'statuses' => [
        'pending' => 'Under review',
        'awaiting_payment' => 'Awaiting payment',
        'published' => 'Validated',
        'rejected' => 'Rejected',
    ],
    'fields' => [
        'slogan' => 'Slogan',
        'status' => 'Status',
        'user' => 'Account',
        'is_admin' => 'Administrator',
        'is_member' => 'Member',
        'make_admin' => 'Make administrator',
        'remove_admin' => 'Remove administration',
        'proposed' => 'Proposed from the app',
        'name' => 'Name',
        'country' => 'Country',
        'logo' => 'Logo',
        // L'aide du champ logo : la conversion `list` en minimum (décisions 2026-11-24-logo-taille-minimale et 2026-11-24-partenaire-logo-original).
        'logo_help' => 'Square logo, at least :pixels × :pixels px.',
        'description' => 'Description',
        'website' => 'Link',
        'cta_label' => 'Button label',
        'published' => 'Published',
        'starts_at' => 'Starts',
        'expires_at' => 'Expires on',
        'featured_until' => 'Featured until',
        'contact_email' => 'Contact email',
        'contact_phone' => 'Contact phone',
        'views_count' => 'Views',
        'clicks_count' => 'Clicks',
    ],
    // « Mes partenaires » dans l'app (décision 2026-11-24-partenaires-par-les-membres).
    // La page d'un partenaire pour ses comptes rattachés (décision 2026-12-05-page-partenaire).
    'space' => [
        // Dans le menu ⋮ de ses fils (décision 2026-12-18-fil-voir-le-partenaire).
        'view' => 'View partner',
        'information' => 'Information',
        // Le menu ⋮ de la page du partenaire (décision 2026-12-05-page-partenaire-menu).
        'public' => 'View public page',
        // Le bouton du bas de la page du partenaire (décision 2026-12-05-page-partenaire-prolonger-texte).
        'extend' => 'Extend subscription',
        // Le même bouton, jamais affiché encore (décision 2026-12-05-choisir-un-abonnement).
        'choose' => 'Choose a subscription',
        'no_subscription' => 'No subscription yet',
        'information_description' => 'Presentation, contact and logo',
        'no_logo' => 'Not provided',
        // Le fil du partenaire, nommé d'après sa validation (décision 2026-12-05-lien-validation).
        'validation' => 'Validation',
    ],
    'member' => [
        // Sous le nom, dans le panneau d'un membre : son arrivée dans le partenaire (décision 2026-12-05-avatar-sous-titre).
        'since' => 'Since :date',
        // La barre fixe de « Partenaires » et « Mes partenaires » (décision 2026-11-24-devenir-partenaire).
        'become' => 'Become a partner',
        'add' => 'Add a partner',
        // Le bouton du champ logo (décision 2026-11-24-champ-fichier-libelle-ajout).
        'add_logo' => 'Add a logo',
        // Les étapes du formulaire de l'app (décision 2026-11-24-etape-presentation).
        'steps' => [
            'presentation' => 'Presentation',
        ],
        'group' => 'Partner area',
        'count' => '{0} No partner|{1} :count partner|[2,*] :count partners',
        // Le nombre de vues, sur les cartes du propriétaire (décision 2026-11-25-compteurs-offres).
        'views' => '{0} 0 views|{1} :count view|[2,*] :count views',
        // Le nombre de clics, pour ses comptes (décision 2026-11-27-fiche-statistiques).
        'clicks' => '{0} 0 clicks|{1} :count click|[2,*] :count clicks',
        'mine' => 'My partners',
        'add' => 'Add a partner',
        // Le menu ⋮ de « Mes partenaires » (décision 2026-12-03-mes-partenaires-ajouter-en-menu).
        'add_menu' => 'Add',
        'edit' => 'Edit the partner',
        // Ses messages non lus, sur sa carte de « Mes partenaires » (décision 2026-12-03-mes-partenaires-non-lus).
        'unread' => '{1} :count unread message|[2,*] :count unread messages',
        'submit' => 'Send for review',
        'save' => 'Save',
        'submitted' => 'Partner sent: the team reviews it before publishing.',
        'saved' => 'Partner saved: the team reviews it again before publishing.',
        // La note du formulaire, à la création seulement (décision 2026-11-24-partenaire-note-creation).
        'review_notice' => 'We will first review your details before showing this partner in the app.',
        // La note du formulaire à la modification, selon le statut (décision 2026-11-24-partenaire-attente-paiement).
        'edit_notice' => [
            'pending' => 'This partner is still being reviewed and is not shown in the app.',
            'rejected' => 'This partner was declined and is not shown in the app.',
            'awaiting_payment' => 'This partner is awaiting payment and is not shown in the app.',
            'shown' => 'This partner is shown in the app.',
            'shown_until' => 'This partner is shown in the app until :date.',
        ],
        'cta_help' => 'The text of the button leading to your link. Empty: « Visit the website ».',
        'empty' => 'No partner yet.',
        'remove' => 'Delete',
        // Le panneau « Membres » d'une notification de partenaire (décision 2026-11-27-partenaire-membres).
        // Le panneau d'un membre, formulaire servi (décision 2026-12-05-membre-formulaire-servi).
        'make_admin' => 'Assign administrator role',
        'unmake_admin' => 'Remove administrator role',
        'admin_made' => 'Administrator added.',
        'admin_unmade' => 'Administrator removed.',
        'members' => 'Members',
        'members_count' => '{0} No members|{1} :count member|[2,*] :count members',
        // Le menu d'une carte de « Mes partenaires » (décision 2026-11-27-mes-partenaires-statistiques).
        'statistics' => 'Statistics',
        // Changer son propre rôle d'administrateur (décision 2026-11-27-membre-administrateur).
        'own_admin' => 'You cannot change your own administrator role.',
        // Se retirer soi-même (décision 2026-11-27-membre-retirer).
        'own_remove' => 'You cannot remove yourself.',
        // « Supprimer » de sa page, un formulaire en panneau (décision 2026-12-16-supprimer-partenaire-dans-le-contenu).
        'remove_title' => 'Delete the partner',
        'remove_text' => 'Its page, statistics and members will be gone for everyone. Only support can restore it.',
        'removed' => 'Partner deleted.',
        // « Quitter » sa page, sauf le dernier administrateur (décision 2026-12-17-quitter-le-partenaire).
        'leave' => 'Leave',
        'leave_title' => 'Leave the partner',
        'leave_text' => 'You will no longer see its page, members or messages. To come back, an administrator will have to invite you.',
        'leave_last_admin' => 'You are its last administrator: first make someone else an administrator in “Members”, or delete the partner.',
        'left' => 'You left the partner.',
        'status' => [
            'shown' => 'Displayed',
            'shown_until' => 'Expires on :date',
            'expires_today' => 'Expires today',
            'expires_tomorrow' => 'Expires tomorrow',
            'expires_in' => 'Expires in :count days',
            'hidden' => 'Not shown',
            'shown_from' => 'Displayed from :date',
            'expired_on' => 'Expired on :date',
        ],
    ],
    // Les comptes qui administrent un partenaire, au back-office.
    'admins' => 'Administrators',
    // « Valider » au back-office (décision 2026-11-24-partenaires-validation-back-office).
    'validate' => [
        'label' => 'Approve',
        'heading' => 'Approve this partner?',
        'description' => 'It becomes « Published » and its accounts are notified.',
        'done' => 'Partner accepted.',
    ],
    // Un changement de statut, aux comptes du partenaire (décision 2026-11-24-partenaires-notifications).
    'message' => [
        'title' => 'Partner message',
        'write' => 'Write',
        'field' => 'Message',
        'placeholder' => 'Your message',
        'submit' => 'Send',
        'sent' => 'Message sent.',
        'subject' => 'New message about “:partner”',
        'intro' => ':name wrote about “:partner”:',
        'open_app' => 'Reply from the :app app.',
        'sms' => ':app: :name wrote about “:partner”. Open the app to read the message.',
    ],
    'notify' => [
        // Les champs changés d'une modification (décision 2026-11-26-partenaire-modifications).
        'changes' => ['line' => ':field: :value', 'empty' => '(empty)', 'before' => ':field (before)', 'after' => ':field (after)', 'at' => 'Last updated', 'by' => 'Updated by', 'menu' => 'History', 'none' => 'No changes recorded.'],
        // La liste « Notifications » : le type « Partenaire », puis un type par statut, ses statuts dans le filtre « Statut » (décision 2026-11-24-notifications-types-groupes-statut).
        'filter_type' => 'Partner',
        'greeting' => 'Hello :name,',
        'salutation' => 'The :app team',
        'title' => [
            'pending' => 'Partner under review',
            'awaiting_payment' => 'Partner awaiting payment',
            'published' => 'Partner accepted',
            'rejected' => 'Partner rejected',
        ],
        'body' => [
            'pending' => 'Your partner « :name » is under review by the team.',
            'awaiting_payment' => 'Your partner “:name” is awaiting payment.',
            'published' => 'Your partner « :name » was accepted by the team.',
            'rejected' => 'Your partner « :name » was rejected by the team.',
        ],
        // Ajouté ou modifié au back-office, aux administrateurs du partenaire (décision 2026-11-24-partenaire-demandes).
        'team' => [
            'created' => 'Your partner “:name” was added by the team.',
            'updated' => 'Your partner “:name” was updated by the team.',
        ],
        'submitted' => [
            'title' => ['created' => 'Partner added', 'updated' => 'Partner updated'],
            'own' => [
                'created' => 'Your partner « :name » is under review: the team checks it before showing it.',
                'updated' => 'Your partner “:name” was updated.',
            ],
            'others' => [
                'created' => '« :name » was added by :actor; it is under review.',
                // Pour les destinataires : le partenaire, sans qui l'a modifié, nommé au-dessus sur la carte (décision
                // 2026-11-26-partenaire-modifie-destinataires).
                'updated' => 'The partner “:name” was updated.',
            ],
        ],
    ],
    // La langue de saisie à la modification (décision 2026-11-24-mes-partenaires-cartes).
    'content_locale' => [
        'step' => 'Language',
        'label' => 'Writing language',
        'help' => 'In which language are you editing this partner? A language to translate is prefilled with an existing text.',
        'translated' => 'translated',
        'to_translate' => 'to translate',
    ],
    // Le rattrapage des fils (décision 2026-12-03-partenaire-fil-des-le-depart).
    'start_threads' => [
        'done' => '{0} No thread started.|{1} :count thread started.|[2,*] :count threads started.',
    ],
    // Invitations to join a partner (decision 2026-12-05-invitations-partenaire).
    'invitation' => [
        'title' => 'Invitation',
        // Le titre de sa carte dans « Notifications », comme « Partenaire accepté » (demande du 2026-12-05).
        'card_title' => 'Partner invitation',
        // Sous « Mes partenaires », dans « Mon espace » (décision 2026-12-05-invitations-en-attente-mes-partenaires).
        'received_count' => '{1} :count invitation received|[2,*] :count invitations received',
        // Les invitations reçues par le compte, à part de celles envoyées par un partenaire (« Invitations en attente »,
        // décision 2026-12-13-invitations-recues).
        'received' => 'Invitations received',
        'received_none' => 'No invitations received.',
        // La recherche d'« Invitations reçues » (décision 2026-12-14-invitations-recues-liste).
        'received_search' => 'Search a partner',
        // Un invité a accepté : ses administrateurs sont prévenus (décision 2026-12-05-invitation-acceptee-administrateurs).
        'joined_title' => 'New member',
        'joined_body' => ':name joined “:partner”.',
        'joined_body_by' => ':name joined “:partner” at the invitation of :inviter.',
        'joined_subject' => ':name joined “:partner” on :app',
        'joined_sms' => ':app: :name joined “:partner”.',
        // Un invité a refusé, signalé comme une acceptation (décision 2026-12-13-invitation-refusee-signalee).
        'declined_title' => 'Invitation declined',
        'declined_body' => ':name declined to join “:partner”.',
        'declined_subject' => ':name declined to join “:partner” on :app',
        'declined_sms' => ':app: :name declined to join “:partner”.',
        'body' => 'You are invited to join the partner “:partner”.',
        'subject' => 'Invitation to join “:partner” on :app',
        'greeting' => 'Hello,',
        'open_app' => 'Open :app to accept or decline the invitation, valid for :days days.',
        'sign_up' => 'Sign up or log in to the :app app with this address or number: the invitation waits for you for :days days.',
        'sms' => ":app: you're invited to join “:partner”. Open the app to answer.",
        'sms_sign_up' => ":app: you're invited to join “:partner”. Sign up or log in to the app with this number to answer.",
        'invalid_phone' => 'This number is not valid.',
        'closed' => 'This invitation no longer awaits an answer.',
        'statuses' => ['pending' => 'Pending', 'accepted' => 'Accepted', 'declined' => 'Declined', 'cancelled' => 'Cancelled', 'expired' => 'Expired'],
        'invite' => 'Invite a member',
        'invite_description' => "The person will receive an invitation to join “:partner”, valid for :days days. You'll only see their name if they accept.",
        'send' => 'Send the invitation',
        'sent' => 'Invitation sent.',
        'accept' => 'Accept',
        'decline' => 'Decline',
        'accept_title' => 'Accept the invitation',
        // Le titre du panneau d'une invitation reçue (décision 2026-12-13-invitation-recue-formulaire).
        'join_title' => 'Invitation received',
        'decline_title' => 'Decline the invitation',
        'accept_description' => "By agreeing to become a member, you'll read its messages and its members will see your name, email and phone number.",
        'decline_description' => "The invitation will be declined; you won't join this partner.",
        'accept_done' => "You're a member.",
        'decline_done' => 'Invitation declined.',
        'contact' => 'Contact',
        'expires' => 'Expires on',
        'expires_on' => 'Expires on :date',
        // Sous le contact d'une invitation en attente (décision 2026-12-13-invitation-invitee-par).
        'invited_by' => 'Invited by :name',
        // La recherche d'« Invitations en attente » (décision 2026-12-13-invitations-recherche).
        'search' => 'Search an email or phone number',
        // En tête d'« Invitations en attente » (décision 2026-12-13-invitations-nombre).
        'pending_heading' => '{1} :count pending invitation|[2,*] :count pending invitations',
        // Sur la deuxième ligne de « Membres » : « 3 membres · 1 en attente » (décision 2026-12-17-membres-ligne-en-attente).
        'pending_short' => ':count pending',
        // La deuxième ligne du bloc « Invitations en attente », sans invitation (décision 2026-12-14-bloc-invitations).
        'none_short' => 'No pending invitations',
        // `partner:purge-invitations` (décision 2026-12-14-purge-invitations).
        'purged' => '{0} No expired invitation.|{1} :count expired invitation deleted.|[2,*] :count expired invitations deleted.',
        'pending' => 'Pending invitations',
        'pending_one' => 'Pending invitation',
        'none' => 'No pending invitations.',
        'cancel' => 'Cancel the invitation',
        'cancel_confirm' => 'Cancel this invitation? The person will no longer be able to accept it.',
        // Le panneau « Annuler l'invitation » (décision 2026-12-17-annuler-invitation-en-panneau).
        'cancel_text' => 'The person will no longer be able to accept it. You can invite them again.',
        'cancelled' => 'Invitation cancelled.',
    ],
    // Validation messages in the back office.
    'team_messages' => [
        'list' => 'Messages',
        'none' => 'No messages.',
        'reply' => 'Reply',
        'reply_field' => 'Your reply',
        'reply_help' => 'Sent to the partner\'s members, signed “Stay”.',
        'replied' => 'Reply sent.',
    ],
];
