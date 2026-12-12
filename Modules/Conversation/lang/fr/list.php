<?php

return [
    'title' => 'Messages',
    'empty' => 'Aucune discussion pour le moment.',
    // « Concerne » et ses sujets (décision 2026-12-09-filtre-messages-offres-partenaires).
    'about' => 'Concerne',
    'abouts' => ['offers' => 'Offres', 'partners' => 'Partenaires'],
    'topic' => 'Sujet',
    // Au singulier ; « Question » : ce qu'un visiteur demande sur une offre avant de réserver (décision
    // 2026-12-12-sujets-des-messages).
    'topics' => ['booking' => 'Réservation', 'question' => 'Question', 'offer_subscription' => 'Abonnement', 'partner_subscription' => 'Abonnement', 'validation' => 'Validation'],
    // Lues ou non (décision 2026-12-09-filtre-messages-lus).
    'read' => 'Lecture',
    'reads' => ['any' => 'Tous', 'unread' => 'Non lus', 'read' => 'Lus'],
    // Le statut d'un sujet (décision 2026-12-09-filtre-messages-statuts).
    'status' => 'Statut',
    // « L'auteur : l'étape » sur la carte d'un groupe (décision 2026-12-09-carte-groupe-auteur).
    'author_quote' => ':name : :message',
    // Sous les filtres : les non lues de la liste (décision 2026-12-09-messages-non-lus-filtres).
    'unread_heading' => '{1} :count message non lu|[2,*] :count messages non lus',
];
