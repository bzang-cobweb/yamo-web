<?php

// Signaler une annonce (contrat 2026-12-21-signaler-une-annonce) ; le motif, le message, l'envoi et le suivi sont ceux
// d'un signalement de membre (`auth::report`).
return [
    'link' => "Signaler l'annonce",
    'title' => 'Signaler une annonce',
    'description' => "Dites-nous ce qui ne va pas : l'équipe examinera cette annonce. L'annonceur ne saura pas que vous l'avez signalée. Vous suivrez votre signalement dans Messages.",
    'message_help' => "Ce qui ne va pas dans l'annonce, pour aider l'équipe.",
    'already' => 'Vous avez déjà signalé cette annonce.',
    'already_notice' => 'Vous avez déjà signalé cette annonce. Suivez votre signalement dans Messages, ou dans Profil › Confidentialité › Signalements.',
    // Signaler un avis, ou la réponse d'un annonceur (contrat 2027-01-01-signaler-un-avis).
    'review' => [
        'reported' => 'Avis concerné',
        'title' => 'Signaler un avis',
        'read' => 'Voir l\'avis',
        'read_title' => 'Avis',
        'link' => "Signaler l'avis",
        'description' => "Dites-nous ce qui ne va pas : l'équipe examinera cet avis. Son auteur ne saura pas que vous l'avez signalé. Un avis négatif n'est pas retiré pour cette raison.",
        'message_help' => "Ce qui ne va pas dans ce texte, pour aider l'équipe.",
        'already' => 'Vous avez déjà signalé cet avis.',
    ],
    'reply' => [
        'reported' => 'Réponse concernée',
        'title' => 'Signaler une réponse',
        'link' => 'Signaler la réponse',
        'see' => 'Voir mon signalement (réponse)',
        'description' => "Dites-nous ce qui ne va pas : l'équipe examinera cette réponse. Son auteur ne saura pas que vous l'avez signalée. Une réponse n'est pas retirée parce qu'elle vous contredit.",
        'already' => 'Vous avez déjà signalé cette réponse.',
    ],
];
