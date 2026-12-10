<?php

// Reviews on offers (decision 2026-11-19-contrat-avis-offres).
return [
    'rating' => 'Rating',
    'comment' => 'Comment',
    'comment_placeholder' => 'Tell others about your experience',
    'create_title' => 'Write a review',
    'edit_title' => 'Edit your review',
    'save' => 'Post your review',
    'saved' => 'Thank you, your review is posted.',
    'delete' => 'Delete your review',
    'delete_confirm' => 'Delete your review of this offer?',
    'deleted' => 'Your review is deleted.',
    // Pas encore de séjour ou de visite terminé (décision 2026-11-22-avis-apres-demande-terminee).
    'not_completed' => 'You can review this offer after a completed stay.',
    // Décision 2026-12-06-vente-arbitrages-audit.
    'not_for_sale' => 'Offers for sale cannot be reviewed.',
    // Décision 2026-12-02-avis-modifiable-14-jours.
    'edit_expired' => 'The period for editing your review has passed.',
    // Les deux donnés (décision 2026-12-08-avis-figes-une-fois-les-deux-donnes).
    'locked' => 'Both reviews have been given: they can no longer be changed.',
    'own_offer' => 'You cannot review your own offer.',
    'resource' => [
        'singular' => 'review',
        'plural' => 'Reviews',
        'offer' => 'Offer',
        'author' => 'Author',
        'rating' => 'Rating',
        'comment' => 'Comment',
        'created_at' => 'Date',
    ],
    // Le formulaire : l'avis de l'autre déjà donné, à l'aveugle (décision 2026-12-09-avis-formulaire-note).
    'other_given' => 'The host has already left their review: you will read it once yours is sent.',
    // « Mes avis » : à donner, donnés, reçus (contrat 2026-12-10-mes-avis).
    'mine' => [
        'title' => 'Reviews',
        'advertiser_title' => 'Reviews',
        'view' => 'Show',
        'empty' => 'No reviews yet.',
        'count' => '{0} No reviews|{1} :count review|[2,*] :count reviews',
        'received_count' => '{0} No reviews about you|{1} :count review about you|[2,*] :count reviews about you',
        'to_give' => 'Reviews to give',
        'given' => 'Your reviews',
        'received' => 'Reviews about you',
        // L'annonceur : les avis des membres sur ses offres (décision 2026-12-10-avis-sur-vos-offres).
        // « Vos avis » de l'hôte : celui qu'il a noté (décision 2026-12-10-vos-avis-hote-voyageur).
        'given_about' => 'Your review of :name',
        'received_offers' => 'Reviews of your listings',
        'received_offers_count' => '{0} No reviews of your listings|{1} :count review of your listings|[2,*] :count reviews of your listings',
    ],
    // Le panneau d'un avis (décision 2026-12-10-avis-panneau).
    'show' => [
        'mine' => 'Your review',
    ],
    // La règle, sous l'en-tête des panneaux de son avis (décision 2026-12-10-avis-photo-et-regle).
    'rule' => [
        'create' => '{1} You can edit it for :count day, as long as the host has not left theirs.|[2,*] You can edit it for :count days, as long as the host has not left theirs.',
        'until' => 'Editable until :date, as long as the host has not left theirs.',
        'owner' => 'Once sent, it can no longer be edited: both reviews are locked.',
    ],
];
