<?php

// Les abonnements (décision 2026-12-03-abonnements).
return [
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
    ],
    'methods' => [
        'orange_money' => 'Orange Money',
        'mtn_momo' => 'MTN MoMo',
        'bank_transfer' => 'Virement bancaire',
        'cash' => 'Espèces',
        'other' => 'Autre',
    ],
    'fields' => [
        'reference' => 'Référence',
        'subscribable' => 'Pour',
        'type' => 'Type',
        'user' => 'Demandé par',
        'status' => 'Statut',
        'months' => 'Durée',
        'amount' => 'Montant',
        'payment_method' => 'Moyen de paiement',
        'payment_reference' => 'Référence de la transaction',
        'period' => 'Période obtenue',
        'processed_by' => 'Traité par',
        'processed_at' => 'Traité le',
        'refusal_reason' => 'Motif du refus',
        'created_at' => 'Demandé le',
    ],
    'types' => [
        'offer' => 'Offre',
        'partner' => 'Partenaire',
    ],
    'months' => '{1} :count mois|[2,*] :count mois',
    'choose' => 'Choisissez un abonnement.',
    'actions' => [
        'validate' => 'Valider le paiement',
        'validate_confirm' => 'Le paiement a-t-il bien été reçu ? L\'affichage sera prolongé et le propriétaire prévenu.',
        'validated' => 'Paiement validé, affichage prolongé.',
        'refuse' => 'Refuser',
        'refused' => 'Abonnement refusé, le propriétaire est prévenu.',
    ],
    'help' => [
        'payment_reference' => 'Le numéro de la transaction Mobile Money ou du virement, pour la retrouver plus tard.',
        'refusal_reason' => 'Envoyé au propriétaire : par exemple « Aucun paiement reçu avec cette référence ».',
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
        ],
        'validated' => [
            'title' => 'Abonnement validé',
            'body' => 'Paiement reçu : « :title » est affiché jusqu\'au :date.',
        ],
        'refused' => [
            'title' => 'Abonnement refusé',
            'body' => 'Le paiement de la prolongation de « :title » (référence :reference) n\'a pas été validé : :reason',
        ],
    ],
    // « Prolonger » sur la carte d'une offre ou d'un partenaire, et son message.
    // La page de l'abonnement d'une offre ou d'un partenaire (décision 2026-12-04-page-abonnement).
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
        'menu' => 'Info paiement',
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
        'awaiting' => 'À répondre',
        'awaiting_filter' => 'Messages sans réponse',
        'replied' => 'Réponse envoyée.',
    ],
    // Le compteur du menu « Abonnements » au back-office (décision 2026-12-04-messages-sans-reponse).
    'badge' => [
        'pending' => '{1} :count en attente de paiement|[2,*] :count en attente de paiement',
        'awaiting' => '{1} :count message sans réponse|[2,*] :count messages sans réponse',
    ],
    'extend' => 'Prolonger',
    // La carte d'une offre ou d'un partenaire, son abonnement en attente.
    // L'écran « Prolonger » : les abonnements proposés, un seul à choisir (décision 2026-12-04-formules-abonnement).
    'form' => [
        'field' => 'Abonnement',
        'ended' => "Plus affiché pour l'instant.",
        // Jamais affiché, sans dates (décision 2026-12-05-formules-pas-encore-affiche).
        // Fini sans abonnement encore (décision 2026-12-05-pas-affiche-sans-abonnement).
        'not_subscribed' => "Pas affiché pour l'instant.",
        'never' => 'Pas encore affiché.',
        'payment' => "Un abonnement payant se règle hors de l'application : la référence et les instructions de paiement arrivent dans vos notifications, et l'affichage est prolongé dès réception du paiement.",
        'submit' => 'Choisir cet abonnement',
        'sent' => "Abonnement choisi. S'il est payant, la référence et les instructions de paiement sont dans vos notifications.",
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
        'once_per_target' => 'Une seule fois par offre ou partenaire',
        'once_per_target_short' => 'Une seule fois',
        'help_once_per_target' => "Coché, une offre ou un partenaire qui l'a déjà eu ne le voit plus parmi les abonnements proposés.",
        'unique' => "Un abonnement de cette durée et de ce nombre d'offres existe déjà pour ce type et ce pays.",
    ],
    'user_plural' => 'Abonnements des membres',
    // Les packs d'offres (contrat 2026-12-14-abonnements-packs).
    'pack' => [
        'open' => 'Voir ses offres',
        'no_offer' => 'Aucune offre dans ce pack : ajoutez-en.',
        'remove_one' => 'Retirer du pack',
        'mine' => 'Mes packs',
        'page_title' => 'Pack',
        'title' => '{1} Pack :count offre|[2,*] Pack :count offres',
        'occupied' => '{1} :used/:count offre|[2,*] :used/:count offres',
        'until' => "Jusqu'au :date",
        'ended_on' => 'Terminé le :date',
        'running' => 'En cours',
        'ended' => 'Terminé',
        'count_running' => '{0} Aucun pack en cours|{1} :count pack en cours|[2,*] :count packs en cours',
        'empty' => "Aucun pack pour l'instant : prenez-en un depuis la page d'une offre.",
        'add' => 'Ajouter des offres',
        'offers_field' => 'Offres',
        'offers_placeholder' => 'Choisir les offres',
        'free_places' => '{0} Aucune place libre|{1} :count place libre|[2,*] :count places libres',
        'choose' => 'Choisissez des offres proposées.',
        'too_many' => '{0} Plus aucune place libre.|{1} Une seule place libre.|[2,*] :count places libres au plus.',
        'add_submit' => 'Ajouter',
        'added' => 'Offres ajoutées au pack.',
        'removed' => 'Offre retirée du pack.',
        'remove_confirm' => "Retirer cette offre du pack ? Elle ne sera plus affichée tant qu'elle n'entre pas dans un pack.",
        'free_for' => '{1} Essai gratuit pendant :count mois|[2,*] Essai gratuit pendant :count mois',
        'per_item' => 'Soit :price par offre',
        'items' => '{1} :count offre|[2,*] :count offres',
        'join' => '{1} Ajouter à mon pack d\'une offre|[2,*] Ajouter à mon pack de :count offres',
        'places' => "{1} :count place libre · jusqu'au :date|[2,*] :count places libres · jusqu'au :date",
        'used' => '{1} Pack · :used sur :count offre|[2,*] Pack · :used sur :count offres',
        'max_items' => "Nombre d'offres",
        'help_max_items' => "Combien d'offres un abonnement de cette formule couvre ; 1 pour un partenaire.",
        'members' => 'Offres du pack',
    ],
    // La page « Tarifs » (décision 2026-12-04-page-tarifs).
    'pricing' => [
        // L'entrée du menu ⋮ de « Mes offres » et « Mes partenaires » (décision 2026-12-04-menu-abonnements).
        'menu' => 'Tarifs',
        // La deuxième ligne du lien « Tarifs » (décision 2026-12-14-tarifs-ligne-a-partir-de).
        'from' => 'À partir de :price par mois',
        'per_month' => ':price par mois',
        'trial_short' => 'Essai gratuit',
        'saving' => '−:percent %',
        'trial' => '{1} Essai gratuit pendant :count mois|[2,*] Essai gratuit pendant :count mois',
        'title' => 'Tarifs',
        'type' => 'Pour',
        'types' => [
            'offer' => 'Offres',
            'partner' => 'Partenaires',
        ],
        'empty' => "Aucun abonnement proposé pour l'instant.",
        'intro' => 'Un abonnement payé et validé pour être affiché.',
    ],
];
