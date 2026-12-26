<?php

// Les abonnements (décision 2026-12-03-abonnements).
return [
    // Le motif d'une demande refusée parce que son compte est vidé.
    'account_deleted' => 'Le compte a été supprimé.',
    // Le motif d'un paiement en attente refusé d'office.
    'target_deleted' => [
        'offer' => 'L\'annonce a été supprimée. Si vous aviez déjà payé, contactez-nous.',
        'partner' => 'Le partenaire a été supprimé. Si vous aviez déjà payé, contactez-nous.',
    ],
    'navigation_group' => 'Paiements',
    'label' => 'Abonnement',
    // Sur sa carte de « Messages », en attente de paiement (décision 2026-12-10-carte-abonnement-comme-fil).
    'card_pending' => 'Paiement en attente',
    'plural' => 'Abonnements',
    'free' => 'Gratuit',
    'status' => [
        'pending' => 'En attente de paiement',
        'validated' => 'Validé',
        'refused' => 'Refusé',
        'cancelled' => 'Annulé',
    ],
    'methods' => [
        'orange_money' => 'Orange Money',
        'mtn_momo' => 'MTN MoMo',
        'bank_transfer' => 'Virement bancaire',
        'cash' => 'Espèces',
        'other' => 'Autre',
    ],
    'fields' => [
        'name' => 'Nom',
        'member' => 'Membre',
        'reference' => 'Référence',
        'type' => 'Type',
        'user' => 'Demandé par',
        'status' => 'Statut',
        'months' => 'Durée',
        'amount' => 'Montant',
        'payment_method' => 'Moyen de paiement',
        'payment_reference' => 'Référence de la transaction',
        'validation_message' => 'Message à l\'annonceur',
        'period' => 'Période obtenue',
        'processed_by' => 'Traité par',
        'processed_at' => 'Traité le',
        'refusal_reason' => 'Motif du refus',
        'created_at' => 'Demandé le',
    ],
    'types' => [
        'offer' => 'Annonce',
        'partner' => 'Partenaire',
        'pack' => 'Pack',
        'offer_featured' => 'Annonce à la une',
        'offer_boosted' => 'Annonce en vedette dans la région',
        'partner_featured' => 'Partenaire en vedette',
    ],
    'months' => '{1} :count mois|[2,*] :count mois',
    'choose' => 'Choisissez un abonnement.',
    'actions' => [
        'validate' => 'Valider le paiement',
        'validate_confirm' => 'Le paiement a-t-il bien été reçu ? L\'affichage sera prolongé et l\'annonceur prévenu.',
        'validated' => 'Paiement validé, affichage prolongé.',
        'refuse' => 'Refuser',
        'refused' => 'Abonnement refusé, l\'annonceur est prévenu.',
    ],
    'help' => [
        'payment_reference' => 'Le numéro de la transaction Mobile Money ou du virement, pour la retrouver plus tard.',
        'validation_message' => 'Facultatif. Envoyé à l\'annonceur dans le fil, sous « Abonnement validé ». La référence de la transaction, elle, reste interne.',
        'refusal_reason' => 'Envoyé à l\'annonceur : par exemple « Aucun paiement reçu avec cette référence ».',
    ],
    'notify' => [
        'greeting' => 'Bonjour :name,',
        'salutation' => "L'équipe :app",
        // L'abonnement, en tête du texte (décision 2026-12-04-notification-abonnement).
        // Une demande dans le fil : sa fin d'affichage d'alors.
        // Une étape validée du fil : sa fin d'affichage.
        'until' => 'jusqu\'au :date',
        'plan' => 'Abonnement : :duration · :amount',
        'open' => 'Voir',
        'requested' => [
            'title' => "Demande d'abonnement",
            'body' => 'Pour prolonger « :title » de :duration, payez :amount avec la référence :reference en motif. L\'affichage sera prolongé dès réception du paiement.',
            'body_pack' => 'Pour activer « :title » pendant :duration, payez :amount avec la référence :reference en motif. Le pack démarrera dès réception du paiement.',
            'body_promotion' => 'Pour mettre en avant « :title » pendant :duration, payez :amount avec la référence :reference en motif. La mise en avant démarrera ou se prolongera dès réception du paiement.',
            'body_team' => 'Paiement à recevoir de :name pour « :title », :duration : :amount, référence :reference.',
        ],
        'validated' => [
            'title' => 'Abonnement validé',
            'body' => 'Paiement reçu : « :title » est affiché jusqu\'au :date.',
            'body_paused' => 'Paiement reçu pour « :title ».',
            'body_pack' => 'Paiement reçu : « :title » court jusqu\'au :date.',
            'body_promotion' => "Paiement reçu : la mise en avant de « :title » court jusqu'au :date.",
        ],
        'refused' => [
            'title' => 'Abonnement refusé',
            'body' => 'Le paiement de la prolongation de « :title » (référence :reference) n\'a pas été validé : :reason',
            'body_pack' => 'Le paiement de « :title » (référence :reference) n\'a pas été validé : :reason',
        ],
        'cancelled' => [
            'title' => 'Prolongation annulée',
            'body' => "La prolongation impayée de « :title » (référence :reference) a été annulée. Il n'y a rien à payer.",
        ],
    ],
    // Les rappels d'un pack (contrat 2026-12-22-rappels-de-fin-de-pack) : bientôt terminé, terminé, premier achat impayé.
    'reminder' => [
        // Sur la carte de « Messages » : « Abonnement · Rappel ».
        'card' => 'Rappel',
        'action' => 'Rappeler',
        'action_today' => "Déjà rappelé aujourd'hui",
        'action_heading' => 'Envoyer un rappel ?',
        'action_to' => '{0,1} À :name, par e-mail et SMS selon ses réglages, et dans la conversation du pack :|[2,*] À :name, par e-mail et SMS selon les réglages de chacun, et dans la conversation du pack :',
        'action_never' => 'Aucun rappel envoyé pour ce pack.',
        'action_last' => 'Dernier rappel : :date.',
        'action_send' => 'Envoyer',
        'action_sent' => 'Rappel envoyé.',
        'action_nothing' => 'Plus rien à rappeler pour ce pack.',
        'button' => 'Voir',
        'sent' => ':count rappel(s) de pack envoyé(s).',
        'extend' => "Vous pouvez le prolonger depuis l'application.",
        'extend_promotion' => "Vous pouvez la prolonger depuis l'application.",
        'renewal' => "Le paiement de la prolongation n'est pas encore confirmé : :amount, avec la référence :reference en motif. Si vous avez déjà payé, ne tenez pas compte de ce message.",
        'ending' => [
            'title' => 'Bientôt terminé',
            'pack' => '« :title » se termine le :date.',
            'partner' => "L'abonnement de « :title » se termine le :date.",
            'promotion' => 'La mise en avant « :kind » de « :title » se termine le :date.',
            'effect_offers' => '{1} Son annonce ne sera plus affichée.|[2,*] Ses :count annonces ne seront plus affichées.',
            'effect_partner' => 'Le partenaire ne sera plus affiché.',
            'effect_kept' => [
                'offer_featured' => "L'annonce restera affichée, mais ne sera plus à la une.",
                'offer_boosted' => "L'annonce restera affichée, mais ne sera plus en vedette dans la région.",
                'partner_featured' => 'Le partenaire restera affiché, mais ne sera plus en vedette.',
            ],
        ],
        'last_day' => [
            'title' => "Se termine aujourd'hui",
            'pack' => "« :title » se termine aujourd'hui, le :date.",
            'partner' => "L'abonnement de « :title » se termine aujourd'hui, le :date.",
            'promotion' => "La mise en avant « :kind » de « :title » se termine aujourd'hui, le :date.",
        ],
        'payment' => [
            'title' => 'Paiement en attente',
            'body' => "Le paiement de « :title » n'est pas encore confirmé : :amount, avec la référence :reference en motif. Tout démarre dès sa réception. Si vous avez déjà payé, ne tenez pas compte de ce message.",
            'body_promotion' => "Le paiement de la mise en avant « :kind » de « :title » n'est pas encore confirmé : :amount, avec la référence :reference en motif. Tout démarre dès sa réception. Si vous avez déjà payé, ne tenez pas compte de ce message.",
        ],
    ],
    // « Prolonger » sur la carte d'une annonce ou d'un partenaire, et son message.
    // La page de l'abonnement d'une annonce ou d'un partenaire (décision 2026-12-04-page-abonnement).
    'history' => [
        'menu' => 'Abonnement',
        'title' => 'Abonnement',
        'empty' => "Aucun abonnement pour l'instant : la période gratuite court, puis « Prolonger » propose les abonnements.",
        'detail' => 'Référence :reference · :date',
        'period' => 'Du :from au :to',
        'pending' => "À payer avec la référence :reference en motif. L'affichage sera prolongé dès réception du paiement.",
    ],
    // Les lignes d'« Info » d'une notification d'abonnement (décision 2026-12-04-info-reference-abonnement).
    'info' => [
        // Le menu ⋮ d'une conversation d'abonnement, et le titre de son panneau (décision 2026-12-09-info-paiement).
        'menu' => 'Paiement',
        'valid_until' => 'Valable jusqu\'au',
    ],
    // Les messages d'un abonnement (décision 2026-12-04-messages-abonnement).
    'message' => [
        'title' => 'Message',
        'write' => 'Écrire',
        'form_title' => "Écrire à l'équipe",
        'field' => 'Votre message',
        'placeholder' => "Votre message à l'équipe…",
        'about' => 'Référence :reference',
        'submit' => 'Envoyer',
        'sent' => 'Message envoyé.',
        'subject' => "Message sur l'abonnement :reference",
        'reply' => 'Répondre',
        'list' => 'Messages',
        'none' => 'Aucun message.',
        'reply_field' => 'Votre réponse',
        'awaiting_filter' => 'Messages sans réponse',
        'replied' => 'Réponse envoyée.',
    ],
    // Les compteurs du menu au back-office : « Abonnements » et « Packs ».
    'badge' => [
        'pending' => '{1} :count en attente de paiement|[2,*] :count en attente de paiement',
        'unread' => '{1} :count pack avec des messages non lus|[2,*] :count packs avec des messages non lus',
    ],
    'extend' => 'Prolonger',
    // La carte d'une annonce ou d'un partenaire, son abonnement en attente.
    // L'écran « Prolonger » : les abonnements proposés, un seul à choisir (décision 2026-12-04-formules-abonnement).
    // L'étape de confirmation de l'abonnement d'un partenaire (décision 2026-12-16-abonnement-partenaire-confirmation).
    'confirm' => [
        'pack_pending_text' => "Votre pack est enregistré et l'annonce y a sa place. Réglez-le avec sa référence ci-dessous : il démarre dès réception du paiement. Vous retrouverez ces informations dans « Mes packs ».",
        'pack_validated_text' => 'Votre pack a démarré.',
        'pending_title' => 'Confirmation',
        'pending_text' => 'Votre demande est enregistrée. Réglez-la avec sa référence ci-dessous : l\'affichage démarre ou se prolonge dès réception du paiement. Vous retrouverez ces informations dans le fil de l\'abonnement.',
        'validated_title' => 'Confirmation',
        'validated_text' => 'Votre partenaire est affiché sur l\'application pendant sa durée.',
    ],
    'form' => [
        // Le texte du formulaire « Abonnement » d'un partenaire, comme celui de « Packs » (décision
        // 2026-12-16-abonnement-partenaire-texte).
        'partner_intro' => 'Un abonnement permet d\'afficher votre partenaire sur l\'application pendant sa durée. Un abonnement payant se règle hors de l\'application ; l\'affichage démarre ou se prolonge dès réception du paiement.',
        // Le titre du panneau d'un partenaire (décision 2026-12-16-partenaire-choisir-un-abonnement).
        'choose_title' => 'Abonnement',
        'field' => 'Abonnement',
        'ended' => "Plus affiché pour l'instant.",
        // Jamais affiché, sans dates (décision 2026-12-05-formules-pas-encore-affiche).
        // Fini sans abonnement encore (décision 2026-12-05-pas-affiche-sans-abonnement).
        'not_subscribed' => "Pas affiché pour l'instant.",
        'never' => 'Pas encore affiché.',
        'payment' => "Un abonnement payant se règle hors de l'application : la référence et les instructions de paiement arrivent dans vos notifications, et l'affichage est prolongé dès réception du paiement.",
        'submit' => 'Choisir cet abonnement',
        'sent' => "Abonnement choisi. S'il est payant, la référence et les instructions de paiement sont dans vos notifications.",
        // Un partenaire : le formulaire rechargé montre la référence et le paiement (décision 2026-12-16-abonnement-partenaire-confirmation).
        'chosen' => 'Abonnement choisi.',
    ],
    // Les abonnements proposés, au back-office.
    'plans' => [
        'label' => 'Abonnement',
        'plural' => 'Abonnements',
        'type' => 'Pour',
        'country' => 'Pays',
        'months' => 'Durée (mois)',
        'price' => 'Prix',
        'active' => 'Proposé',
        'help_price' => 'Dans la devise du pays. 0 : gratuit, prolongé tout de suite.',
        'help_active' => "Décoché, il n'apparaît plus dans « Tarifs » ni au choix d'un abonnement ; les abonnements et packs en cours restent visibles.",
        'starts_at' => 'Proposé à partir du',
        'expires_at' => "Proposé jusqu'au",
        'help_period' => 'Proposé à partir de cette date.',
        'help_expires_at' => "Vide : sans fin, proposé sans limite. Hors de la période, il n'apparaît plus dans « Tarifs » ni au choix d'un abonnement ; les abonnements et packs en cours restent visibles.",
        'period' => 'Période',
        'period_between' => 'Du :from au :until',
        'period_from' => 'À partir du :date, sans fin',
        'period_until' => "Jusqu'au :date",
        // Décision 2026-12-13-formule-une-seule-fois.
        'once_per_target' => 'Une seule fois par annonce ou partenaire',
        'once_per_target_short' => 'Une seule fois',
        'help_once_per_target' => "Coché, une annonce ou un partenaire qui l'a déjà eu ne le voit plus parmi les abonnements proposés.",
        'unique' => "Un abonnement de cette durée et de ce nombre d'annonces existe déjà pour ce type et ce pays.",
    ],
    // Des jours ajoutés par l'équipe (contrat 2026-12-23-ajouter-des-jours-a-un-pack).
    'days' => [
        'title' => 'Jours ajoutés',
        'count' => '{1} :count jour|[2,*] :count jours',
        // Dans le fil, où Stay signe déjà.
        'added_in_thread' => [
            'pack' => '{1} :days ajouté à « :title ».|[2,*] :days ajoutés à « :title ».',
            'partner' => "{1} :days ajouté à l'abonnement de « :title ».|[2,*] :days ajoutés à l'abonnement de « :title ».",
            'promotion' => '{1} :days ajouté à la mise en avant « :kind » de « :title ».|[2,*] :days ajoutés à la mise en avant « :kind » de « :title ».',
        ],
        // En e-mail et SMS.
        'added' => [
            'pack' => "L'équipe :app a ajouté :days à « :title ».",
            'partner' => "L'équipe :app a ajouté :days à l'abonnement de « :title ».",
            'promotion' => "L'équipe :app a ajouté :days à la mise en avant « :kind » de « :title ».",
        ],
        'end' => [
            'pack' => 'Il se termine maintenant le :date.',
            'partner' => 'Il se termine maintenant le :date.',
            'promotion' => 'Elle se termine maintenant le :date.',
        ],
        'restarted' => [
            'pack' => "Il court de nouveau, jusqu'au :date.",
            'partner' => "Il court de nouveau, jusqu'au :date.",
            'promotion' => "Elle court de nouveau, jusqu'au :date.",
        ],
        'action' => 'Ajouter des jours',
        'submit' => 'Ajouter',
        'field' => 'Nombre de jours',
        'ends' => 'Fin du pack',
        'reason' => 'Motif',
        'reason_help' => "Pour l'équipe seulement : le membre ne le voit pas.",
        'paused' => 'en pause : ses jours restants suivront à la réactivation',
        'to' => '{1} :name sera prévenu par e-mail et SMS selon ses réglages, et dans la conversation du pack.|[2,*] :name seront prévenus par e-mail et SMS selon les réglages de chacun, et dans la conversation du pack.',
        'to_suspended' => "{1} :name est suspendu : le message l'attendra dans la conversation du pack, sans e-mail ni SMS.|[2,*] :name sont suspendus : le message les attendra dans la conversation du pack, sans e-mail ni SMS.",
        'to_nobody' => 'Personne ne sera prévenu : aucun compte ne lit la conversation de ce pack.',
        'done' => 'Jours ajoutés.',
        'changed' => "Rien n'a été ajouté : ce pack a changé entre-temps. Vérifiez sa fin.",
        'date' => 'Date',
        'by' => 'Par',
    ],
    'user_plural' => 'Abonnements membres',
    // Les packs d'annonces (contrat 2026-12-14-abonnements-packs).
    'pack' => [
        // Sa page au back-office (contrat 2026-12-22-page-packs-back-office).
        'admin' => [
            'plural' => 'Packs',
            'places' => 'Places',
            'state' => 'État',
            'plan' => 'Formule actuelle',
            'contents' => 'Contenu',
            'open' => 'Voir le pack',
        ],
        'delete_title' => 'Supprimer le pack',
        'offers_link' => 'Annonces',
        // Le titre de la liste des annonces d'un pack, le nom du pack dessous (décision 2026-12-15-pack-annonces-titre-annonces).
        'offers_title' => 'Annonces du pack',
        'members' => 'Annonces du pack',
        'offers' => '{1} :count annonce|[2,*] :count annonces',
        'open' => 'Voir ses annonces',
        'no_offer' => 'Aucune annonce dans ce pack : ajoutez-en.',
        'remove_text' => "Sa place dans « :pack » se libère. Elle ne sera plus affichée tant qu'elle n'entre pas dans un pack.",
        'remove_one' => 'Retirer du pack',
        'mine' => 'Mes packs',
        'page_title' => 'Pack',
        'title' => '{1} Pack :count annonce|[2,*] Pack :count annonces',
        'occupied' => '{1} :used/:count annonce|[2,*] :used/:count annonces',
        'until' => "Jusqu'au :date",
        'ended_on' => 'Terminé le :date',
        'extended_until' => "Prolongé jusqu'au :date",
        'paused' => 'En pause',
        'running' => 'En cours',
        'per_month' => ':price / mois',
        'count' => '{0} Aucun pack|{1} :count pack|[2,*] :count packs',
        'running_until' => 'En cours jusqu\'au :date',
        // Ses pastilles, comme celles d'un partenaire (décision 2026-12-17-pastilles-des-packs).
        'expires_on' => 'Expire le :date',
        'expires_in' => 'Expire dans :count jours',
        'expires_tomorrow' => 'Expire demain',
        'expires_today' => "Expire aujourd'hui",
        'expired_on' => 'Expiré le :date',
        'ended' => 'Terminé',
        'count_running' => '{0} Aucun pack en cours|{1} :count pack en cours|[2,*] :count packs en cours',
        'line_pending' => '{1} :count en attente|[2,*] :count en attente',
        'line_running' => '{1} :count en cours|[2,*] :count en cours',
        'empty' => 'Aucun pack pour l\'instant.',
        'add' => 'Ajouter des annonces',
        // Le titre de son panneau (« formulaire ajouter des annonces titre du panel sélectionner des annonces »).
        'add_title' => 'Sélectionner des annonces',
        'offers_field' => 'Annonces',
        'offers_placeholder' => 'Choisir les annonces',
        'free_places' => '{0} Aucune place libre|{1} :count place libre|[2,*] :count places libres',
        'choose' => 'Choisissez des annonces proposées.',
        'too_many' => '{0} Plus aucune place libre.|{1} Une seule place libre.|[2,*] :count places libres au plus.',
        'add_submit' => 'Ajouter',
        'added' => 'Annonces ajoutées au pack.',
        'removed' => 'Annonce retirée du pack.',
        'remove_confirm' => "Retirer cette annonce du pack ? Elle ne sera plus affichée tant qu'elle n'entre pas dans un pack.",
        'free_for' => '{1} Essai gratuit pendant :count mois|[2,*] Essai gratuit pendant :count mois',
        'per_item' => 'Soit :price par annonce',
        'items' => '{1} :count annonce|[2,*] :count annonces',
        'places' => "{1} :count place libre · jusqu'au :date|[2,*] :count places libres · jusqu'au :date",
        'used' => '{1} Pack · :used sur :count annonce|[2,*] Pack · :used sur :count annonces',
        'max_items' => "Nombre d'annonces",
        'help_max_items' => "Combien d'annonces un abonnement de cette formule couvre ; 1 pour un partenaire.",
        // Acheter un pack (contrat 2026-12-14-acheter-un-pack).
        'awaiting_payment' => 'Paiement en attente',
        'refused' => 'Refusé',
        'buy' => 'Prendre un pack',
        // Le bouton du bas de « Mes packs », vers « Packs » : on vient d'abord comparer (« renomme en Voir les packs »).
        'see' => 'Voir les packs',
        'buy_one' => 'Prendre ce pack',
        'buy_text' => 'Vous recevrez la référence et les instructions de paiement. Le pack démarrera dès réception du paiement, pour un mois.',
        'buy_free_text' => 'Il démarre aujourd\'hui.',
        'buy_free_submit' => 'Activer l\'essai gratuit',
        // « Prendre un pack » depuis la page d'une annonce (décision 2026-12-16-prendre-un-pack-depuis-une-annonce).
        'no_room' => 'Aucun de vos packs n\'a de place pour cette annonce.',
        'available' => '{1} :count pack disponible|[2,*] :count packs disponibles',
        // « Les packs » depuis « Mes packs » (décision 2026-12-16-les-packs-en-panneau).
        'taken' => 'Pack pris. S\'il est payant, sa référence et le paiement sont dans « Mes packs ».',
        'buy_new' => 'Prendre un nouveau pack',
        'name_help' => 'Donnez un nom à votre pack pour le retrouver facilement parmi vos packs. Vous pourrez le changer depuis sa page.',
        'plan_field' => 'Formule',
        'save' => 'Enregistrer',
        // La confirmation suit un pack payant : elle donne sa référence et le paiement (décision
        // 2026-12-18-prendre-un-pack-confirmation).
        'taken_for_offer' => 'Pack pris, l\'annonce y est ajoutée.',
        'bought' => 'Pack demandé : sa référence et le paiement sont dans « Mes packs ».',
        'bought_free' => 'Essai gratuit activé : ajoutez-y vos annonces depuis « Mes packs ».',
        'choose_title' => 'Choisir un pack',
        'choose_submit' => 'Ajouter au pack',
        'extend' => 'Prolonger ce pack',
        'view' => 'Voir le pack',
        'thread' => 'Messages',
        'none' => 'Dans aucun pack',
        'menu_rename' => 'Renommer',
        'menu_delete' => 'Supprimer',
        'name_label' => 'Nom',
        'places_used' => '{1} :used/:count place|[2,*] :used/:count places',
        'rename' => 'Renommer le pack',
        'rename_submit' => 'Enregistrer',
        'renamed' => 'Pack renommé.',
        'delete' => 'Supprimer le pack',
        'delete_confirm' => 'Supprimer ce pack ? Sa demande, ses paiements et ses messages avec l\'équipe seront supprimés, et ses annonces en sortiront. C\'est définitif.',
        'deleted' => 'Pack supprimé.',
    ],
    // La page « Tarifs » (décision 2026-12-04-page-tarifs).
    'pricing' => [
        // L'entrée du menu ⋮ de « Mes annonces » et « Mes partenaires » (décision 2026-12-04-menu-abonnements).
        'menu' => 'Tarifs',
        // Celui des partenaires, dans « Espace partenaire » et en titre de leur liste (décision 2026-12-17-tarifs-partenaires-abonnements).
        'partner_menu' => 'Abonnements',
        // La deuxième ligne du lien « Tarifs » (décision 2026-12-14-tarifs-ligne-a-partir-de).
        'from' => 'À partir de :price par mois',
        'per_month' => ':price par mois',
        'trial_short' => 'Essai gratuit',
        'saving' => '−:percent %',
        'trial' => '{1} Essai gratuit pendant :count mois|[2,*] Essai gratuit pendant :count mois',
        'title' => 'Tarifs',
        // Le titre de « Tarifs » des annonces : leurs abonnements sont des packs (« renommer titre tarifs par packs »).
        'offer_title' => 'Packs',
        'type' => 'Pour',
        'types' => [
            'offer' => 'Annonces',
            'partner' => 'Partenaires',
            'offer_featured' => 'À la une',
            'offer_boosted' => 'En vedette dans la région',
            'partner_featured' => 'Partenaire en vedette',
        ],
        'empty' => "Aucun abonnement proposé pour l'instant.",
        'intro' => 'Un abonnement payé et validé pour être affiché.',
        // En tête de « Packs » : à quoi sert un pack (« afficher un message qui indique à quoi sert un pack »).
        // Avec son paiement (« mentionner aussi le paiement d'un pack »), en deux phrases (« texte trop long »).
        'offer_intro' => 'Un pack permet de regrouper et d\'afficher vos annonces pendant sa durée. Un pack payant se règle hors de l\'application et démarre dès réception du paiement.',
    ],
    // La mise en avant d'une annonce, son pack à elle, comme l'abonnement d'un partenaire (décision
    // 2026-12-18-mise-en-avant-comme-abonnement-partenaire).
    // Supprimer l'abonnement d'un partenaire ou d'une annonce (décision 2026-12-18-supprimer-abonnement-partout).
    'delete' => [
        'title' => 'Supprimer l\'abonnement',
        'confirm' => 'Supprimer cet abonnement ? Sa demande, ses paiements et ses messages avec l\'équipe seront supprimés. C\'est définitif.',
        'done' => 'Abonnement supprimé.',
    ],
    // Annuler une prolongation en attente (contrat 2026-12-23-annuler-une-prolongation-impayee).
    'cancel_extension' => [
        'title' => 'Annuler la prolongation',
        'confirm_pack' => "Votre pack ne change pas. Si vous avez déjà payé, n'annulez pas : écrivez-nous depuis « Messages ».",
        'confirm' => "Votre abonnement actuel ne change pas. Si vous avez déjà payé, n'annulez pas : écrivez-nous depuis « Messages ».",
        'done' => 'Prolongation annulée.',
        'processed' => 'Cette demande est déjà traitée : elle ne peut plus être annulée.',
    ],
    'promotion' => [
        'none' => "Aucun abonnement pour l'instant",
        'extend' => "Prolonger l'abonnement",
        'view' => "Voir l'annonce",
        'chosen' => 'Formule choisie.',
        'pending_text' => "Votre demande est enregistrée. Réglez-la avec sa référence ci-dessous : la mise en avant démarre ou se prolonge dès réception du paiement. Vous retrouverez ces informations sur la page de l'annonce.",
        'validated_text' => 'Votre annonce est mise en avant pendant sa durée.',
        'submit' => 'Choisir cette formule',
        'offer_featured' => [
            'label' => 'À la une',
            'title' => 'Abonnement À la une',
            'intro' => "Votre annonce apparaît dans le bloc « À la une » de l'accueil et en tête de la recherche pendant sa durée. Cet abonnement vaut uniquement pour cette annonce : il ne peut pas être passé à une autre. Votre annonce doit être publiée et affichée (dans un pack en cours) pour être mise en avant. Une formule payante se règle hors de l'application ; la mise en avant démarre ou se prolonge dès réception du paiement.",
            // Le bloc « Aucun abonnement pour l'instant » de sa page : à quoi sert l'abonnement, en détail (décision
            // 2026-12-19-mise-en-avant-explication).
            'details' => "Avec cet abonnement, votre annonce est mise en avant pendant toute la durée choisie :\n• elle apparaît dans le bloc « À la une », en haut de l'accueil, que voient tous les visiteurs de son pays ; les annonces de ce bloc sont tirées au hasard parmi celles à la une à chaque affichage : quand elles sont plus nombreuses que les places, la vôtre n'y figure pas à chaque fois ;\n• elle passe en tête de la recherche, avant les autres annonces.\nCet abonnement vaut uniquement pour cette annonce : il ne peut pas être passé à une autre.\nVotre annonce doit être publiée et affichée (dans un pack en cours) pour être mise en avant.\nUne formule payante se règle hors de l'application avec sa référence, et la mise en avant démarre dès réception du paiement.",
            'buy' => 'Mettre à la une',
            'until' => "À la une jusqu'au :date",
        ],
        'offer_boosted' => [
            'label' => 'En vedette dans la région',
            'title' => 'Abonnement En vedette dans la région',
            'intro' => "Votre annonce passe en tête du carrousel de sa région sur l'accueil et de la recherche dans sa région, après les annonces « À la une », pendant sa durée. Cet abonnement vaut uniquement pour cette annonce : il ne peut pas être passé à une autre. Votre annonce doit être publiée et affichée (dans un pack en cours) pour être mise en avant. Une formule payante se règle hors de l'application ; la mise en avant démarre ou se prolonge dès réception du paiement.",
            // Le bloc « Aucun abonnement pour l'instant » de sa page : à quoi sert l'abonnement, en détail (décision
            // 2026-12-19-mise-en-avant-explication).
            'details' => "Avec cet abonnement, votre annonce est mise en avant dans sa région pendant toute la durée choisie :\n• elle passe en tête du carrousel de sa région sur l'accueil, celui que voient les visiteurs qui cherchent dans cette région ;\n• elle passe en tête de la recherche dans sa région, juste après les annonces « À la une » ;\n• elle y reste devant les autres annonces de la région ; les annonces en vedette sont tirées au hasard entre elles à chaque affichage : quand elles sont plus nombreuses que les places, la vôtre n'y figure pas à chaque fois.\nCet abonnement vaut uniquement pour cette annonce : il ne peut pas être passé à une autre.\nVotre annonce doit être publiée et affichée (dans un pack en cours) pour être mise en avant.\nUne formule payante se règle hors de l'application avec sa référence, et la mise en avant démarre dès réception du paiement.",
            'buy' => 'Mettre en vedette dans la région',
            'until' => "En vedette jusqu'au :date",
        ],
        'partner_featured' => [
            'label' => 'En vedette',
            'title' => 'Abonnement En vedette',
            'intro' => "Votre partenaire passe en tête du carrousel de partenaires de l'accueil et de la page « Partenaires » pendant sa durée. Il doit être affiché (son abonnement en cours) pour être mis en avant. Une formule payante se règle hors de l'application ; la mise en avant démarre ou se prolonge dès réception du paiement.",
            // À quoi sert l'abonnement, en détail, en tête de ses formules (contrat 2026-12-20-partenaire-en-vedette).
            'details' => "Avec cet abonnement, votre partenaire est mis en avant pendant toute la durée choisie :\n• il passe en tête du carrousel de partenaires de l'accueil, que voient tous les visiteurs de son pays ; les partenaires en vedette sont tirés au hasard entre eux à chaque affichage : quand ils sont plus nombreux que les places, le vôtre n'y figure pas à chaque fois ;\n• il passe en tête de la page « Partenaires ».\nIl doit être affiché (son abonnement en cours) pour être mis en avant.\nUne formule payante se règle hors de l'application avec sa référence, et la mise en avant démarre dès réception du paiement.",
            'buy' => 'Mettre en vedette',
            'until' => "En vedette jusqu'au :date",
            'view' => 'Voir le partenaire',
            'pending_text' => 'Votre demande est enregistrée. Réglez-la avec sa référence ci-dessous : la mise en avant démarre ou se prolonge dès réception du paiement. Vous retrouverez ces informations sur la page du partenaire, dans « En vedette ».',
            'validated_text' => 'Votre partenaire est mis en avant pendant sa durée.',
        ],
    ],
];
