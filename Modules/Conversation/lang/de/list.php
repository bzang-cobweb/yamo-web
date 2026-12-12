<?php

return [
    'title' => 'Nachrichten',
    'empty' => 'Noch keine Unterhaltungen.',
    // « Concerne » et ses sujets (décision 2026-12-09-filtre-messages-offres-partenaires).
    'about' => 'Betrifft',
    'abouts' => ['offers' => 'Angebote', 'partners' => 'Partner'],
    'topic' => 'Thema',
    // Au singulier ; « Question » : ce qu'un visiteur demande sur une offre avant de réserver (décision
    // 2026-12-12-sujets-des-messages).
    'topics' => ['booking' => 'Buchung', 'question' => 'Frage', 'offer_subscription' => 'Abonnement', 'partner_subscription' => 'Abonnement', 'validation' => 'Prüfung'],
    // Lues ou non (décision 2026-12-09-filtre-messages-lus).
    'read' => 'Gelesen',
    'reads' => ['any' => 'Alle', 'unread' => 'Ungelesen', 'read' => 'Gelesen'],
    // Le statut d'un sujet (décision 2026-12-09-filtre-messages-statuts).
    'status' => 'Status',
    // « L'auteur : l'étape » sur la carte d'un groupe (décision 2026-12-09-carte-groupe-auteur).
    'author_quote' => ':name: :message',
    // Sous les filtres : les non lues de la liste (décision 2026-12-09-messages-non-lus-filtres).
    'unread_heading' => '{1} :count ungelesene Nachricht|[2,*] :count ungelesene Nachrichten',
];
