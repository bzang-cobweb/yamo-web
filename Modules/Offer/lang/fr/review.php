<?php

// Avis sur les offres (décision 2026-11-19-contrat-avis-offres).
return [
    'rating' => 'Note',
    'comment' => 'Commentaire',
    'comment_placeholder' => 'Racontez votre expérience',
    'create_title' => 'Donner votre avis',
    'edit_title' => 'Modifier votre avis',
    'save' => 'Publier votre avis',
    'saved' => 'Merci, votre avis est publié.',
    'delete' => 'Supprimer votre avis',
    'delete_confirm' => 'Supprimer votre avis sur cette offre ?',
    'deleted' => 'Votre avis est supprimé.',
    // Pas encore de séjour ou de visite terminé (décision 2026-11-22-avis-apres-demande-terminee).
    'not_completed' => 'Vous pourrez donner votre avis après un séjour terminé dans ce logement.',
    // Décision 2026-12-06-vente-arbitrages-audit.
    'not_for_sale' => 'On ne donne pas d\'avis sur une offre à vendre.',
    // Décision 2026-12-02-avis-modifiable-14-jours.
    'edit_expired' => 'Le délai pour modifier votre avis est passé.',
    // Les deux donnés (décision 2026-12-08-avis-figes-une-fois-les-deux-donnes).
    'locked' => 'Les deux avis sont donnés : ils ne se modifient plus.',
    'own_offer' => 'Vous ne pouvez pas donner votre avis sur votre propre offre.',
    'resource' => [
        'singular' => 'avis',
        'plural' => 'Avis',
        'offer' => 'Offre',
        'author' => 'Auteur',
        'rating' => 'Note',
        'comment' => 'Commentaire',
        'created_at' => 'Date',
    ],
    // Le formulaire : l'avis de l'autre déjà donné, à l'aveugle (décision 2026-12-09-avis-formulaire-note).
    'other_given' => 'Le propriétaire a déjà donné son avis : vous le lirez une fois le vôtre envoyé.',
    // « Mes avis » : à donner, donnés, reçus (contrat 2026-12-10-mes-avis).
    'mine' => [
        'title' => 'Avis',
        'advertiser_title' => 'Avis',
        'view' => 'Afficher',
        'empty' => 'Aucun avis pour l\'instant.',
        'count' => '{0} Aucun avis|{1} :count avis|[2,*] :count avis',
        'received_count' => '{0} Aucun avis sur vous|{1} :count avis sur vous|[2,*] :count avis sur vous',
        'to_give' => 'Avis à donner',
        'given' => 'Vos avis',
        'received' => 'Avis sur vous',
        // L'annonceur : les avis des membres sur ses offres (décision 2026-12-10-avis-sur-vos-offres).
        // « Vos avis » de l'hôte : celui qu'il a noté (décision 2026-12-10-vos-avis-hote-voyageur).
        'given_about' => 'Votre avis sur :name',
        'received_offers' => 'Avis sur vos offres',
        'received_offers_count' => '{0} Aucun avis sur vos offres|{1} :count avis sur vos offres|[2,*] :count avis sur vos offres',
    ],
    // Le panneau d'un avis (décision 2026-12-10-avis-panneau).
    'show' => [
        'mine' => 'Votre avis',
    ],
    // La règle, sous l'en-tête des panneaux de son avis (décision 2026-12-10-avis-photo-et-regle).
    'rule' => [
        'create' => '{1} Vous pourrez le modifier pendant :count jour, tant que le propriétaire n\'a pas donné le sien.|[2,*] Vous pourrez le modifier pendant :count jours, tant que le propriétaire n\'a pas donné le sien.',
        'until' => 'Modifiable jusqu\'au :date, tant que le propriétaire n\'a pas donné le sien.',
        'owner' => 'Une fois envoyé, il ne se modifie plus : les deux avis sont figés.',
    ],
];
