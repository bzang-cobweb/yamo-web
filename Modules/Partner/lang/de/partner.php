<?php

// Le module Partner : les partenaires de l'accueil (décision 2026-11-23-module-partenaires).

return [
    'singular' => 'Partner',
    'plural' => 'Partner',
    'sections' => [
        'identity' => 'Partner',
        'content' => 'Was die App zeigt',
        'campaign' => 'Kampagne',
        'contact' => 'Kontakt',
        'stats' => 'Statistik',
    ],
    // Décision 2026-11-24-partenaires-statuts.
    'statuses' => [
        'pending' => 'In Prüfung',
        'awaiting_payment' => 'Zahlung ausstehend',
        'published' => 'Bestätigt',
        'rejected' => 'Abgelehnt',
    ],
    'fields' => [
        'slogan' => 'Slogan',
        'status' => 'Status',
        'user' => 'Konto',
        'is_admin' => 'Administrator',
        'is_member' => 'Mitglied',
        'make_admin' => 'Zum Administrator machen',
        'remove_admin' => 'Administration entziehen',
        'proposed' => 'Aus der App vorgeschlagen',
        'name' => 'Name',
        'country' => 'Land',
        'logo' => 'Logo',
        // L'aide du champ logo : la conversion `list` en minimum (décisions 2026-11-24-logo-taille-minimale et 2026-11-24-partenaire-logo-original).
        'logo_help' => 'Quadratisches Logo, mindestens :pixels × :pixels px.',
        'description' => 'Beschreibung',
        'website' => 'Link',
        'cta_label' => 'Schaltflächentext',
        'published' => 'Veröffentlicht',
        'starts_at' => 'Beginn',
        'expires_at' => 'Läuft ab am',
        'featured_until' => 'Hervorgehoben bis',
        'contact_email' => 'Kontakt-E-Mail',
        'contact_phone' => 'Kontakttelefon',
        'views_count' => 'Aufrufe',
        'clicks_count' => 'Klicks',
    ],
    // « Mes partenaires » dans l'app (décision 2026-11-24-partenaires-par-les-membres).
    // La page d'un partenaire pour ses comptes rattachés (décision 2026-12-05-page-partenaire).
    'space' => [
        // Dans le menu ⋮ de ses fils (décision 2026-12-18-fil-voir-le-partenaire).
        'view' => 'Partner ansehen',
        'information' => 'Informationen',
        // Le menu ⋮ de la page du partenaire (décision 2026-12-05-page-partenaire-menu).
        'public' => 'Öffentliche Seite ansehen',
        // Le bouton du bas de la page du partenaire (décision 2026-12-05-page-partenaire-prolonger-texte).
        'extend' => 'Abonnement verlängern',
        // Le même bouton, jamais affiché encore (décision 2026-12-05-choisir-un-abonnement).
        'choose' => 'Abonnement wählen',
        'no_subscription' => 'Noch kein Abonnement',
        'information_description' => 'Präsentation, Kontakt und Logo',
        'no_logo' => 'Nicht angegeben',
        // Le fil du partenaire, nommé d'après sa validation (décision 2026-12-05-lien-validation).
        'validation' => 'Prüfung',
    ],
    'member' => [
        // Sous le nom, dans le panneau d'un membre : son arrivée dans le partenaire (décision 2026-12-05-avatar-sous-titre).
        'since' => 'Seit :date',
        // La barre fixe de « Partenaires » et « Mes partenaires » (décision 2026-11-24-devenir-partenaire).
        'become' => 'Partner werden',
        'add' => 'Partner hinzufügen',
        // Le bouton du champ logo (décision 2026-11-24-champ-fichier-libelle-ajout).
        'add_logo' => 'Logo hinzufügen',
        // Les étapes du formulaire de l'app (décision 2026-11-24-etape-presentation).
        'steps' => [
            'presentation' => 'Präsentation',
        ],
        'group' => 'Partnerbereich',
        'count' => '{0} Kein Partner|{1} :count Partner|[2,*] :count Partner',
        // Le nombre de vues, sur les cartes du propriétaire (décision 2026-11-25-compteurs-offres).
        'views' => '{0} 0 Aufrufe|{1} :count Aufruf|[2,*] :count Aufrufe',
        // Le nombre de clics, pour ses comptes (décision 2026-11-27-fiche-statistiques).
        'clicks' => '{0} 0 Klicks|{1} :count Klick|[2,*] :count Klicks',
        'mine' => 'Meine Partner',
        'add' => 'Partner hinzufügen',
        // Le menu ⋮ de « Mes partenaires » (décision 2026-12-03-mes-partenaires-ajouter-en-menu).
        'add_menu' => 'Hinzufügen',
        'edit' => 'Partner bearbeiten',
        // Ses messages non lus, sur sa carte de « Mes partenaires » (décision 2026-12-03-mes-partenaires-non-lus).
        'unread' => '{1} :count ungelesene Nachricht|[2,*] :count ungelesene Nachrichten',
        'submit' => 'Zur Prüfung senden',
        'save' => 'Speichern',
        'submitted' => 'Partner gesendet: Das Team prüft ihn vor der Veröffentlichung.',
        'saved' => 'Partner gespeichert: Das Team prüft ihn vor der Veröffentlichung erneut.',
        // La note du formulaire, à la création seulement (décision 2026-11-24-partenaire-note-creation).
        'review_notice' => 'Wir prüfen zuerst Ihre Angaben, bevor wir diesen Partner in der App anzeigen.',
        // La note du formulaire à la modification, selon le statut (décision 2026-11-24-partenaire-attente-paiement).
        'edit_notice' => [
            'pending' => 'Dieser Partner wird noch geprüft und wird in der App nicht angezeigt.',
            'rejected' => 'Dieser Partner wurde abgelehnt und wird in der App nicht angezeigt.',
            'awaiting_payment' => 'Für diesen Partner steht die Zahlung noch aus; er wird in der App nicht angezeigt.',
            'shown' => 'Dieser Partner wird in der App angezeigt.',
            'shown_until' => 'Dieser Partner wird bis zum :date in der App angezeigt.',
        ],
        'cta_help' => 'Der Text der Schaltfläche zu Ihrem Link. Leer: « Website besuchen ».',
        'empty' => 'Noch kein Partner.',
        'remove' => 'Löschen',
        // Le panneau « Membres » d'une notification de partenaire (décision 2026-11-27-partenaire-membres).
        // Le panneau d'un membre, formulaire servi (décision 2026-12-05-membre-formulaire-servi).
        'make_admin' => 'Administratorrolle zuweisen',
        'unmake_admin' => 'Administratorrolle entfernen',
        'admin_made' => 'Administrator hinzugefügt.',
        'admin_unmade' => 'Administrator entfernt.',
        'members' => 'Mitglieder',
        'members_count' => '{0} Keine Mitglieder|{1} :count Mitglied|[2,*] :count Mitglieder',
        // Le menu d'une carte de « Mes partenaires » (décision 2026-11-27-mes-partenaires-statistiques).
        'statistics' => 'Statistiken',
        // Changer son propre rôle d'administrateur (décision 2026-11-27-membre-administrateur).
        'own_admin' => 'Sie können Ihre eigene Administratorrolle nicht ändern.',
        // Se retirer soi-même (décision 2026-11-27-membre-retirer).
        'own_remove' => 'Sie können sich nicht selbst entfernen.',
        // « Supprimer » de sa page, un formulaire en panneau (décision 2026-12-16-supprimer-partenaire-dans-le-contenu).
        'remove_title' => 'Partner löschen',
        'remove_text' => 'Seine Seite, Statistiken und Mitglieder verschwinden für alle. Nur der Support kann ihn wiederherstellen.',
        'removed' => 'Partner gelöscht.',
        // « Quitter » sa page, sauf le dernier administrateur (décision 2026-12-17-quitter-le-partenaire).
        'leave' => 'Verlassen',
        'leave_title' => 'Partner verlassen',
        'leave_text' => 'Sie sehen seine Seite, Mitglieder und Nachrichten nicht mehr. Um zurückzukehren, muss ein Administrator Sie einladen.',
        'leave_last_admin' => 'Sie sind sein letzter Administrator: Ernennen Sie zuerst unter „Mitglieder“ einen anderen Administrator oder löschen Sie den Partner.',
        'left' => 'Sie haben den Partner verlassen.',
        'status' => [
            'shown' => 'Angezeigt',
            'shown_until' => 'Läuft am :date ab',
            'expires_today' => 'Läuft heute ab',
            'expires_tomorrow' => 'Läuft morgen ab',
            'expires_in' => 'Läuft in :count Tagen ab',
            'hidden' => 'Nicht angezeigt',
            'shown_from' => 'Angezeigt ab :date',
            'expired_on' => 'Abgelaufen am :date',
        ],
    ],
    // Les comptes qui administrent un partenaire, au back-office.
    'admins' => 'Administratoren',
    // « Valider » au back-office (décision 2026-11-24-partenaires-validation-back-office).
    'validate' => [
        'label' => 'Freigeben',
        'heading' => 'Diesen Partner freigeben?',
        'description' => 'Er wird « Veröffentlicht » und seine Konten werden benachrichtigt.',
        'done' => 'Partner angenommen.',
    ],
    // Un changement de statut, aux comptes du partenaire (décision 2026-11-24-partenaires-notifications).
    'message' => [
        'title' => 'Partner-Nachricht',
        'write' => 'Schreiben',
        'field' => 'Nachricht',
        'placeholder' => 'Ihre Nachricht',
        'submit' => 'Senden',
        'sent' => 'Nachricht gesendet.',
        'subject' => 'Neue Nachricht zu „:partner“',
        'intro' => ':name hat zu „:partner“ geschrieben:',
        'open_app' => 'Antworten Sie in der App :app.',
        'sms' => ':app: :name hat zu „:partner“ geschrieben. Öffnen Sie die App, um die Nachricht zu lesen.',
    ],
    'notify' => [
        // Les champs changés d'une modification (décision 2026-11-26-partenaire-modifications).
        'changes' => ['line' => ':field: :value', 'empty' => '(leer)', 'before' => ':field (vorher)', 'after' => ':field (nachher)', 'at' => 'Zuletzt geändert', 'by' => 'Geändert von', 'menu' => 'Verlauf', 'none' => 'Keine Änderungen gespeichert.'],
        // La liste « Notifications » : le type « Partenaire », puis un type par statut, ses statuts dans le filtre « Statut » (décision 2026-11-24-notifications-types-groupes-statut).
        'filter_type' => 'Partner',
        'greeting' => 'Hallo :name,',
        'salutation' => 'Das Team von :app',
        'title' => [
            'pending' => 'Partner in Prüfung',
            'awaiting_payment' => 'Partner: Zahlung ausstehend',
            'published' => 'Partner angenommen',
            'rejected' => 'Partner abgelehnt',
        ],
        'body' => [
            'pending' => 'Ihr Partner « :name » ist beim Team in Prüfung.',
            'awaiting_payment' => 'Für Ihren Partner „:name“ steht die Zahlung noch aus.',
            'published' => 'Ihr Partner « :name » wurde vom Team angenommen.',
            'rejected' => 'Ihr Partner « :name » wurde vom Team abgelehnt.',
        ],
        // Ajouté ou modifié au back-office, aux administrateurs du partenaire (décision 2026-11-24-partenaire-demandes).
        'team' => [
            'created' => 'Ihr Partner „:name“ wurde vom Team hinzugefügt.',
            'updated' => 'Ihr Partner „:name“ wurde vom Team geändert.',
        ],
        'submitted' => [
            'title' => ['created' => 'Partner hinzugefügt', 'updated' => 'Partner geändert'],
            'own' => [
                'created' => 'Ihr Partner « :name » ist in Prüfung: Das Team prüft ihn, bevor er angezeigt wird.',
                'updated' => 'Ihr Partner „:name“ wurde geändert.',
            ],
            'others' => [
                'created' => '« :name » wurde von :actor hinzugefügt; er ist in Prüfung.',
                // Pour les destinataires : le partenaire, sans qui l'a modifié, nommé au-dessus sur la carte (décision
                // 2026-11-26-partenaire-modifie-destinataires).
                'updated' => 'Der Partner „:name“ wurde geändert.',
            ],
        ],
    ],
    // La langue de saisie à la modification (décision 2026-11-24-mes-partenaires-cartes).
    'content_locale' => [
        'step' => 'Sprache',
        'label' => 'Eingabesprache',
        'help' => 'In welcher Sprache bearbeiten Sie diesen Partner? Eine zu übersetzende Sprache wird mit einem vorhandenen Text vorausgefüllt.',
        'translated' => 'übersetzt',
        'to_translate' => 'zu übersetzen',
    ],
    // Le rattrapage des fils (décision 2026-12-03-partenaire-fil-des-le-depart).
    'start_threads' => [
        'done' => '{0} Kein Verlauf eröffnet.|{1} :count Verlauf eröffnet.|[2,*] :count Verläufe eröffnet.',
    ],
    // Einladungen zu einem Partner (Entscheidung 2026-12-05-invitations-partenaire).
    'invitation' => [
        'title' => 'Einladung',
        // Le titre de sa carte dans « Notifications », comme « Partenaire accepté » (demande du 2026-12-05).
        'card_title' => 'Partner-Einladung',
        // Sous « Mes partenaires », dans « Mon espace » (décision 2026-12-05-invitations-en-attente-mes-partenaires).
        'received_count' => '{1} :count erhaltene Einladung|[2,*] :count erhaltene Einladungen',
        // Les invitations reçues par le compte, à part de celles envoyées par un partenaire (« Invitations en attente »,
        // décision 2026-12-13-invitations-recues).
        'received' => 'Erhaltene Einladungen',
        'received_none' => 'Keine erhaltenen Einladungen.',
        // La recherche d'« Invitations reçues » (décision 2026-12-14-invitations-recues-liste).
        'received_search' => 'Partner suchen',
        // Un invité a accepté : ses administrateurs sont prévenus (décision 2026-12-05-invitation-acceptee-administrateurs).
        'joined_title' => 'Neues Mitglied',
        'joined_body' => ':name ist „:partner“ beigetreten.',
        'joined_body_by' => ':name ist „:partner“ auf Einladung von :inviter beigetreten.',
        'joined_subject' => ':name ist „:partner“ auf :app beigetreten',
        'joined_sms' => ':app: :name ist „:partner“ beigetreten.',
        // Un invité a refusé, signalé comme une acceptation (décision 2026-12-13-invitation-refusee-signalee).
        'declined_title' => 'Einladung abgelehnt',
        'declined_body' => ':name hat abgelehnt, „:partner“ beizutreten.',
        'declined_subject' => ':name hat abgelehnt, „:partner“ auf :app beizutreten',
        'declined_sms' => ':app: :name hat abgelehnt, „:partner“ beizutreten.',
        'body' => 'Sie sind eingeladen, dem Partner „:partner“ beizutreten.',
        'subject' => 'Einladung zu „:partner“ auf :app',
        'greeting' => 'Hallo,',
        'open_app' => 'Öffnen Sie :app, um die Einladung anzunehmen oder abzulehnen; sie gilt :days Tage.',
        'sign_up' => 'Registrieren Sie sich oder melden Sie sich in der App :app mit dieser Adresse oder Nummer an: Die Einladung wartet :days Tage auf Sie.',
        'sms' => ':app: Sie sind eingeladen, „:partner“ beizutreten. Öffnen Sie die App, um zu antworten.',
        'sms_sign_up' => ':app: Sie sind eingeladen, „:partner“ beizutreten. Registrieren Sie sich oder melden Sie sich mit dieser Nummer in der App an, um zu antworten.',
        'invalid_phone' => 'Diese Nummer ist ungültig.',
        'closed' => 'Diese Einladung wartet nicht mehr auf eine Antwort.',
        'statuses' => ['pending' => 'Ausstehend', 'accepted' => 'Angenommen', 'declined' => 'Abgelehnt', 'cancelled' => 'Storniert', 'expired' => 'Abgelaufen'],
        'invite' => 'Mitglied einladen',
        'invite_description' => 'Die Person erhält eine Einladung zu „:partner“, gültig :days Tage. Ihren Namen sehen Sie erst, wenn sie annimmt.',
        'send' => 'Einladung senden',
        'sent' => 'Einladung gesendet.',
        'accept' => 'Annehmen',
        'decline' => 'Ablehnen',
        'accept_title' => 'Einladung annehmen',
        // Le titre du panneau d'une invitation reçue (décision 2026-12-13-invitation-recue-formulaire).
        'join_title' => 'Erhaltene Einladung',
        'decline_title' => 'Einladung ablehnen',
        'accept_description' => 'Wenn Sie zustimmen, Mitglied zu werden, lesen Sie seine Nachrichten und seine Mitglieder sehen Ihren Namen, Ihre E-Mail-Adresse und Ihre Telefonnummer.',
        'decline_description' => 'Die Einladung wird abgelehnt; Sie treten diesem Partner nicht bei.',
        'accept_done' => 'Sie sind Mitglied.',
        'decline_done' => 'Einladung abgelehnt.',
        'contact' => 'Kontakt',
        'expires' => 'Läuft ab am',
        'expires_on' => 'Läuft ab am :date',
        // Sous le contact d'une invitation en attente (décision 2026-12-13-invitation-invitee-par).
        'invited_by' => 'Eingeladen von :name',
        // La recherche d'« Invitations en attente » (décision 2026-12-13-invitations-recherche).
        'search' => 'E-Mail oder Telefonnummer suchen',
        // En tête d'« Invitations en attente » (décision 2026-12-13-invitations-nombre).
        'pending_heading' => '{1} :count ausstehende Einladung|[2,*] :count ausstehende Einladungen',
        // Sur la deuxième ligne de « Membres » : « 3 membres · 1 en attente » (décision 2026-12-17-membres-ligne-en-attente).
        'pending_short' => ':count ausstehend',
        // La deuxième ligne du bloc « Invitations en attente », sans invitation (décision 2026-12-14-bloc-invitations).
        'none_short' => 'Keine ausstehenden Einladungen',
        // `partner:purge-invitations` (décision 2026-12-14-purge-invitations).
        'purged' => '{0} Keine abgelaufene Einladung.|{1} :count abgelaufene Einladung gelöscht.|[2,*] :count abgelaufene Einladungen gelöscht.',
        'pending' => 'Ausstehende Einladungen',
        'pending_one' => 'Ausstehende Einladung',
        'none' => 'Keine ausstehenden Einladungen.',
        'cancel' => 'Einladung stornieren',
        'cancel_confirm' => 'Diese Einladung stornieren? Die Person kann sie dann nicht mehr annehmen.',
        // Le panneau « Annuler l'invitation » (décision 2026-12-17-annuler-invitation-en-panneau).
        'cancel_text' => 'Die Person kann sie dann nicht mehr annehmen. Sie können sie erneut einladen.',
        'cancelled' => 'Einladung storniert.',
    ],
    // Nachrichten der Prüfung im Back-Office.
    'team_messages' => [
        'list' => 'Nachrichten',
        'none' => 'Keine Nachrichten.',
        'reply' => 'Antworten',
        'reply_field' => 'Ihre Antwort',
        'reply_help' => 'An die Mitglieder des Partners gesendet, unterzeichnet mit „Stay“.',
        'replied' => 'Antwort gesendet.',
    ],
];
