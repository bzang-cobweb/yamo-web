<?php

// Les abonnements (décision 2026-12-03-abonnements).
return [
    'navigation_group' => 'Paiements',
    'label' => 'Abonnement',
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
        'days' => 'Durée',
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
    'days' => '{1} :count jour|[2,*] :count jours',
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
        'open' => 'Voir',
        'requested' => [
            'title' => 'Prolongation à payer',
            'body' => 'Pour prolonger « :title » de :days jours, payez :amount avec la référence :reference en motif. L\'affichage sera prolongé dès réception du paiement.',
        ],
        'validated' => [
            'title' => 'Prolongation validée',
            'body' => 'Paiement reçu : « :title » est affiché jusqu\'au :date.',
        ],
        'refused' => [
            'title' => 'Prolongation refusée',
            'body' => 'Le paiement de la prolongation de « :title » (référence :reference) n\'a pas été validé : :reason',
        ],
    ],
    // « Prolonger » sur la carte d'une offre ou d'un partenaire, et son message.
    'extend' => 'Prolonger',
    'extended' => "Affichage prolongé jusqu'au :date.",
    'requested' => 'Demande de prolongation envoyée : :amount à payer. La référence et les instructions sont dans vos notifications.',
    // La carte d'une offre ou d'un partenaire, son abonnement en attente.
    'pending_detail' => 'Prolongation en attente de paiement · :reference',
];
