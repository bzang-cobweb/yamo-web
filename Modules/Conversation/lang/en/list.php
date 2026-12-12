<?php

return [
    'title' => 'Messages',
    'empty' => 'No conversations yet.',
    // « Concerne » et ses sujets (décision 2026-12-09-filtre-messages-offres-partenaires).
    'about' => 'About',
    'abouts' => ['offers' => 'Offers', 'partners' => 'Partners'],
    'topic' => 'Subject',
    // Au singulier ; « Question » : ce qu'un visiteur demande sur une offre avant de réserver (décision
    // 2026-12-12-sujets-des-messages).
    'topics' => ['booking' => 'Booking', 'question' => 'Question', 'offer_subscription' => 'Subscription', 'partner_subscription' => 'Subscription', 'validation' => 'Validation'],
    // Lues ou non (décision 2026-12-09-filtre-messages-lus).
    'read' => 'Read',
    'reads' => ['any' => 'All', 'unread' => 'Unread', 'read' => 'Read'],
    // Le statut d'un sujet (décision 2026-12-09-filtre-messages-statuts).
    'status' => 'Status',
    // « L'auteur : l'étape » sur la carte d'un groupe (décision 2026-12-09-carte-groupe-auteur).
    'author_quote' => ':name: :message',
    // Sous les filtres : les non lues de la liste (décision 2026-12-09-messages-non-lus-filtres).
    'unread_heading' => '{1} :count unread message|[2,*] :count unread messages',
];
