<?php

// Les mesures prises sur un membre et leurs fils (contrat 2026-12-21-mesures-d-un-signalement).
return [
    'kinds' => [
        'warning' => 'Avertissement',
        'offer_deactivated' => 'Annonce désactivée',
        'suspended' => 'Compte suspendu',
        'closed' => 'Compte fermé',
    ],
    'status' => [
        'offer_deactivated' => 'Désactivée',
        'offer_deactivated_ended' => 'Réactivée',
        'suspended' => 'Suspendu',
        'suspended_ended' => 'Réactivé',
        'closed' => 'Fermé',
        'closed_ended' => 'Restauré',
    ],
    // Un rappel de règle par motif.
    'rules' => [
        'behavior' => "Sur Stay, chaque membre est traité avec respect : pas d'insultes, de menaces, de harcèlement ni de discrimination.",
        'fraud' => "Sur Stay, on ne demande jamais de paiement, d'acompte ou de document en dehors de ce qui est convenu, ni de quitter l'app pour échapper à ses règles.",
        'inappropriate' => 'Les photos, textes et messages publiés sur Stay doivent rester décents et respectueux, sans contenu choquant, violent ou illégal.',
        'false_info' => 'Une annonce doit dire vrai : prix, adresse, caractéristiques et photos doivent correspondre au logement proposé.',
        'other' => "Chaque membre s'engage à respecter les règles d'utilisation de Stay.",
    ],
    // La première ligne de chaque fil.
    'issued' => [
        'warning' => "Votre compte a été signalé à l'équipe Stay, qui a constaté un manquement à nos règles : « :reason ».\n\n:rule\n\nSi cela se reproduit, votre compte pourra être suspendu ou fermé.",
        'offer_deactivated' => "Votre annonce « :title » a été signalée à l'équipe Stay, qui a constaté un manquement à nos règles : « :reason ».\n\n:rule\n\nElle est désactivée : elle n'est plus visible ni réservable. Vous pouvez la modifier ; seule l'équipe peut la remettre en ligne. Répondez ici une fois corrigée, ou pour vous expliquer.",
        'suspended' => "Votre compte a été suspendu par l'équipe Stay pour manquement à nos règles : « :reason ».\n\n:rule\n\nPendant la suspension, votre profil et vos annonces ne sont plus visibles.",
        'suspended_without_report' => "Votre compte a été suspendu par l'équipe Stay pour manquement à nos règles.\n\nPendant la suspension, votre profil et vos annonces ne sont plus visibles.",
        'closed' => "Après examen d'un signalement, l'équipe Stay a fermé votre compte pour manquement à nos règles : « :reason ».\n\n:rule\n\nVos annonces ne sont plus en ligne et vos réservations à venir ont été annulées. Vous ne pouvez plus vous connecter ni créer un nouveau compte.\n\nSi vous pensez qu'il s'agit d'une erreur, écrivez-nous à :contact dans les 30 jours.",
        'closed_without_report' => "L'équipe Stay a fermé votre compte pour manquement à nos règles.\n\nVos annonces ne sont plus en ligne et vos réservations à venir ont été annulées. Vous ne pouvez plus vous connecter ni créer un nouveau compte.\n\nSi vous pensez qu'il s'agit d'une erreur, écrivez-nous à :contact dans les 30 jours.",
    ],
    // Le message de l'équipe, prérempli au back-office.
    'default_message' => [
        'warning' => 'Merci de respecter ces règles à l\'avenir. Vous pouvez nous répondre ici si vous souhaitez vous expliquer.',
        'offer_deactivated' => 'Corrigez votre annonce, puis écrivez-nous ici : nous la vérifierons.',
    ],
    // La fin d'une mesure.
    'ended' => [
        'offer_deactivated' => ['label' => 'Annonce réactivée', 'text' => 'Votre annonce « :title » est de nouveau en ligne.'],
        'suspended' => ['label' => 'Compte réactivé', 'text' => 'Votre compte est de nouveau actif. Merci de respecter les règles de Stay.'],
        'closed' => ['label' => "Compte restauré par l'équipe", 'text' => "Votre compte a été restauré par l'équipe Stay."],
    ],
    'suspended' => [
        'subject' => 'Votre compte Stay est suspendu',
        'alert' => "Votre compte Stay est suspendu pendant que l'équipe examine un manquement à nos règles. Pour toute question, écrivez-nous à :contact.",
    ],
    'closed' => [
        'subject' => 'Votre compte Stay a été fermé',
    ],
    'subjects' => [
        'warning' => "Avertissement de l'équipe Stay",
        'offer_deactivated' => 'Votre annonce « :title » a été désactivée',
        'suspended' => 'Votre compte Stay est suspendu',
        'closed' => 'Votre compte Stay a été fermé',
    ],
    'thread' => [
        'team_message' => "Message de l'équipe",
        'message' => 'Message',
        'write' => 'Écrire',
        'write_title' => "Écrire à l'équipe",
        'placeholder' => 'Une explication, une correction…',
        'send' => 'Envoyer',
        'sent' => "Message envoyé à l'équipe.",
        // Le back-office.
        'list' => 'Messages au membre',
        'reply_help' => 'Envoyée au membre signalé, signée « Stay ». Ne dites jamais qui l\'a signalé.',
    ],
    'notify' => [
        'greeting' => 'Bonjour :name,',
        'see_messages' => "Retrouvez le détail dans l'app, onglet Messages.",
        'open_app' => "Retrouvez-le dans l'app, onglet Messages.",
        'salutation' => "L'équipe :app",
        'sms' => ':app — :subject : :text',
    ],
    // « Marquer traité ».
    // La fiche d'un membre au back-office.
    'admin' => [
        'tab' => 'Mesures',
        'warnings' => 'Avertissements',
        'closed_at' => 'Fermé par l\'équipe le',
    ],
    'member_message' => 'Message au membre',
    'member_message_help' => 'Envoyé au membre signalé après le rappel de la règle enfreinte, signé « Stay ».',
    'confirm_deletion' => 'Le compte sera fermé et ses réservations à venir annulées.',
    'deactivated_offers' => 'Annonces désactivées par l\'équipe',
    'reactivate' => 'Réactiver',
    'reactivated' => 'Annonce réactivée.',
    'identifier_blocked' => 'Cet identifiant ne peut pas être utilisé. Pour toute question, écrivez-nous à :contact.',
    'closed_login' => "Ce compte a été fermé par l'équipe. Pour toute question, écrivez-nous à :contact.",
];
