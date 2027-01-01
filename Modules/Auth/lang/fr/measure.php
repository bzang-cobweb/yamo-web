<?php

// Les mesures prises sur un membre et leurs fils (contrat 2026-12-21-mesures-d-un-signalement).
return [
    // « Concerne » de Messages (décision 2026-12-25-filtre-messages-equipe).
    'about' => 'Équipe :app',
    'kinds' => [
        'warning' => 'Avertissement',
        'offer_deactivated' => 'Annonce désactivée',
        'offer_deleted' => 'Annonce supprimée',
        'review_removed' => 'Avis retiré',
        'reply_removed' => 'Réponse retirée',
        'suspended' => 'Compte suspendu',
        'closed' => 'Compte fermé',
    ],
    'status' => [
        'offer_deactivated' => 'Désactivée',
        'offer_deactivated_ended' => 'Réactivée',
        'offer_deleted' => 'Supprimée',
        'offer_deleted_ended' => 'Restaurée',
        'review_removed' => 'Retiré',
        'review_removed_ended' => 'Remis',
        'reply_removed' => 'Retirée',
        'reply_removed_ended' => 'Remise',
        'suspended' => 'Suspendu',
        'suspended_ended' => 'Réactivé',
        'closed' => 'Fermé',
        'closed_ended' => 'Restauré',
    ],
    // Un rappel de règle par motif.
    'rules' => [
        'behavior' => "Sur Stay, chaque membre est traité avec respect : pas d'insultes, de menaces, de harcèlement ni de discrimination.",
        'fraud' => "Sur Stay, on ne demande jamais de paiement, d'acompte ou de document en dehors de ce qui est convenu, ni de verser quoi que ce soit avant d'être sur place, ni de quitter l'app pour échapper à ses règles.",
        'inappropriate' => 'Les photos, textes et messages publiés sur Stay doivent rester décents et respectueux, sans contenu choquant, violent ou illégal.',
        'false_info' => 'Une annonce doit dire vrai : prix, adresse, caractéristiques et photos doivent correspondre à ce qui est proposé.',
        'other' => "Chaque membre s'engage à respecter les règles d'utilisation de Stay.",
    ],
    // La première ligne de chaque fil.
    'issued' => [
        // De l'équipe d'elle-même, sans signalement (contrat 2026-12-21-mesures-sans-signalement).
        'warning_direct' => "Votre compte ne respecte pas nos règles : « :reason ».\n\n:rule\n\nSi cela se reproduit, votre compte pourra être suspendu ou fermé.",
        'offer_deactivated_direct' => "Votre annonce « :title » ne respecte pas nos règles : « :reason ».\n\n:rule\n\nElle est désactivée : elle n'est plus visible ni réservable. Vous pouvez la modifier ; seule l'équipe peut la remettre en ligne. Répondez ici une fois corrigée, ou pour vous expliquer.",
        // Supprimée par l'équipe, sans règle citée (contrat 2026-12-24-annonce-supprimee-ou-restauree-par-l-equipe).
        'offer_deleted_without_report' => "Votre annonce « :title » a été supprimée. Elle n'est plus visible ni réservable.\n\nPour toute question, répondez ici.",
        'suspended_direct' => "Votre compte a été suspendu pour manquement à nos règles : « :reason ».\n\n:rule\n\nPendant la suspension, votre profil et vos annonces ne sont plus visibles.",
        'closed_direct' => "L'équipe Stay a fermé votre compte pour manquement à nos règles : « :reason ».\n\n:rule\n\nVos annonces ne sont plus en ligne et vos réservations à venir ont été annulées. Vous ne pouvez plus vous connecter ni créer un nouveau compte.\n\nSi vous pensez qu'il s'agit d'une erreur, écrivez-nous à :contact dans les 30 jours.",
        'warning' => "Votre compte a été signalé et ne respecte pas nos règles : « :reason ».\n\n:rule\n\nSi cela se reproduit, votre compte pourra être suspendu ou fermé.",
        // Depuis le signalement d'une annonce : laquelle.
        'warning_offer' => "Votre annonce « :title » a été signalée et ne respecte pas nos règles : « :reason ».\n\n:rule\n\nElle reste en ligne : corrigez-la. Si cela se reproduit, elle pourra être désactivée. Répondez ici une fois corrigée, ou pour vous expliquer.",
        'offer_deactivated' => "Votre annonce « :title » a été signalée et ne respecte pas nos règles : « :reason ».\n\n:rule\n\nElle est désactivée : elle n'est plus visible ni réservable. Vous pouvez la modifier ; seule l'équipe peut la remettre en ligne. Répondez ici une fois corrigée, ou pour vous expliquer.",
        'suspended' => "Votre compte a été suspendu pour manquement à nos règles : « :reason ».\n\n:rule\n\nPendant la suspension, votre profil et vos annonces ne sont plus visibles.",
        'suspended_without_report' => "Votre compte a été suspendu pour manquement à nos règles.\n\nPendant la suspension, votre profil et vos annonces ne sont plus visibles.",
        'closed' => "Après examen d'un signalement, l'équipe Stay a fermé votre compte pour manquement à nos règles : « :reason ».\n\n:rule\n\nVos annonces ne sont plus en ligne et vos réservations à venir ont été annulées. Vous ne pouvez plus vous connecter ni créer un nouveau compte.\n\nSi vous pensez qu'il s'agit d'une erreur, écrivez-nous à :contact dans les 30 jours.",
        'closed_without_report' => "L'équipe Stay a fermé votre compte pour manquement à nos règles.\n\nVos annonces ne sont plus en ligne et vos réservations à venir ont été annulées. Vous ne pouvez plus vous connecter ni créer un nouveau compte.\n\nSi vous pensez qu'il s'agit d'une erreur, écrivez-nous à :contact dans les 30 jours.",
    ],
    // À la fin du message d'une annonce désactivée qui est dans un pack (décision 2026-12-22-statut-sans-effet-sur-les-packs).
    'pack_kept' => "Elle garde sa place dans votre pack ; vous pouvez l'en retirer pour y mettre une autre annonce.",
    // À la fin du message d'une annonce désactivée qui a des réservations (contrat 2026-12-25-reservations-d-une-annonce-desactivee).
    'offer_bookings' => [
        'kept' => 'Ses réservations en cours sont maintenues.',
        'cancelled' => '{1} Sa réservation pas commencée est annulée, et le client prévenu.|[2,*] Ses :count réservations pas commencées sont annulées, et les clients prévenus.',
        'started' => '{1} Une réservation commencée ou prévue aujourd\'hui est maintenue.|[2,*] :count réservations commencées ou prévues aujourd\'hui sont maintenues.',
    ],
    // À la fin du message d'une annonce supprimée qui était mise en avant.
    'promotion_lost' => "Sa mise en avant, payée jusqu'au :date, est perdue.",
    'promotion_lost_paused' => 'Sa mise en avant, en pause pendant la suspension de votre compte, est perdue.',
    // La fin d'une mesure.
    'ended' => [
        'review_removed' => ['label' => 'Avis remis', 'text' => "Votre avis sur :about est de nouveau pris en compte, tel que vous l'aviez écrit."],
        'reply_removed' => ['label' => 'Réponse remise', 'text' => 'Votre réponse à l\'avis sur :about est de nouveau visible, telle que vous l\'aviez écrite.'],
        'offer_deactivated' => ['label' => 'Annonce réactivée', 'published' => 'Votre annonce « :title » est de nouveau en ligne.', 'draft' => 'Votre annonce « :title » a été réactivée. Elle est en brouillon : vérifiez-la, puis publiez-la.', 'archived' => 'Votre annonce « :title » a été réactivée. Elle est archivée, comme avant.'],
        // Restaurée par l'équipe : son nouveau statut.
        'offer_deleted' => ['label' => 'Annonce restaurée', 'draft' => 'Votre annonce « :title » a été restaurée. Elle est en brouillon : vérifiez-la, puis publiez-la.', 'archived' => 'Votre annonce « :title » a été restaurée. Elle est archivée.', 'deactivated' => "Votre annonce « :title » a été restaurée. Elle reste désactivée par l'équipe."],
        'suspended' => ['label' => 'Compte réactivé', 'text' => 'Votre compte est de nouveau actif. Merci de respecter les règles de Stay.', 'text_packs' => 'Votre compte est de nouveau actif. :packs Merci de respecter les règles de Stay.', 'packs' => '{1} Votre pack reprend là où il s\'était arrêté.|[2,*] Vos packs reprennent là où ils s\'étaient arrêtés.'],
        'closed' => ['label' => "Compte restauré par l'équipe", 'text' => 'Votre compte a été restauré.', 'alert' => "Votre compte a été restauré par l'équipe Stay."],
    ],
    'suspended' => [
        'subject' => 'Votre compte Stay est suspendu',
        'alert' => "Votre compte Stay est suspendu pendant que l'équipe examine un manquement à nos règles. Pour toute question, écrivez-nous à :contact.",
        // Ce que deviennent ses réservations (contrat 2026-12-22-suspension-et-packs).
        'cancelled' => 'Vos réservations pas commencées sont annulées.',
        'kept' => 'Un séjour déjà commencé continue : l\'autre membre a votre téléphone.',
        'kept_visits' => "{1} Votre visite d'aujourd'hui est maintenue : l'autre membre a votre téléphone.|[2,*] Vos visites d'aujourd'hui sont maintenues : les autres membres ont votre téléphone.",
    ],
    'closed' => [
        'subject' => 'Votre compte Stay a été fermé',
    ],
    'subjects' => [
        'warning' => "Avertissement de l'équipe Stay",
        'warning_offer' => 'Avertissement sur votre annonce « :title »',
        'offer_deactivated' => 'Votre annonce « :title » a été désactivée',
        'offer_deleted' => 'Votre annonce « :title » a été supprimée',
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
        'list' => 'Membre signalé',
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
        'rule' => 'Règle enfreinte',
        'rule_help' => 'Rappelée au membre dans son fil.',
        'rule_optional_help' => 'Facultative : rappelée au membre dans son fil ; sans elle, « pour manquement à nos règles ».',
        'warn' => 'Avertir',
        'warned' => 'Avertissement envoyé.',
        'deactivate' => 'Désactiver',
        'deactivated' => 'Annonce désactivée.',
        'bookings' => 'Ses réservations',
        'bookings_keep' => 'Les garder',
        'bookings_cancel' => 'Annuler celles qui n\'ont pas commencé',
        'bookings_cancel_help' => 'Pour une fraude ou un logement dangereux. Les clients sont prévenus ; une réservation annulée ne revient pas.',
        'bookings_accepted' => '{1} :count acceptée pas commencée|[2,*] :count acceptées pas commencées',
        'bookings_pending' => ':count en attente',
        'bookings_started' => '{1} :count réservation commencée ou prévue aujourd\'hui est gardée.|[2,*] :count réservations commencées ou prévues aujourd\'hui sont gardées.',
        // La fenêtre « Réactiver » : le statut qu'elle retrouve.
        'reactivate_as' => [
            'published' => 'Elle sera de nouveau publiée, et l\'annonceur prévenu.',
            'draft' => 'Elle reviendra en brouillon : l\'annonceur, prévenu, pourra la publier.',
            'archived' => 'Elle redeviendra archivée, comme avant sa désactivation, et l\'annonceur sera prévenu.',
        ],
        'cancel_bookings' => 'Annuler ses réservations',
        // Fermer la confirmation : « Annuler » se confondrait avec l'annulation elle-même.
        'cancel_bookings_back' => 'Retour',
        'cancel_bookings_confirm' => 'Celles qui n\'ont pas commencé seront annulées et les clients prévenus. Une réservation annulée ne revient pas.',
        'bookings_cancelled' => '{0} Aucune réservation à annuler.|{1} Une réservation annulée.|[2,*] :count réservations annulées.',
        'tab' => 'Mesures',
        'warnings' => 'Avertissements',
        'closed_at' => 'Fermé par l\'équipe le',
    ],
    // Le fil d'un avis retiré (contrat 2026-12-25-moderation-et-delai-des-avis) ; `:about` : « Studio meublé », ou le client noté.
    'review' => [
        'subject' => 'Votre avis sur :about a été retiré',
        // L'e-mail et le SMS, sous leur sujet.
        'alert' => "Motif : :reason.\n\n:rule\n\nIl n'est plus visible et ne compte plus dans les notes. Vous ne pouvez pas en donner un autre pour ce séjour.\n\nSi vous pensez qu'il s'agit d'une erreur, répondez-nous dans l'app, onglet Messages.",
        'removed' => "Votre avis sur :about a été retiré : « :reason ».\n\n:rule\n\nIl n'est plus visible et ne compte plus dans les notes. Vous ne pouvez pas en donner un autre pour ce séjour.",
        'note' => "Message de l'équipe : :note",
        'contest' => "Si vous pensez qu'il s'agit d'une erreur, répondez ici.",
        'rules' => [
            'behavior' => "Un avis reste respectueux : pas d'insultes, de menaces ni de discrimination.",
            'fraud' => "Un avis ne sert pas à tromper ni à obtenir de l'argent ou un avantage.",
            'inappropriate' => 'Un avis ne contient ni propos choquant ou illégal, ni information privée sur une autre personne.',
            'false_info' => 'Un avis raconte votre propre expérience, sans fait inventé.',
            'other' => "Chaque membre s'engage à respecter les règles d'utilisation de Stay.",
        ],
    ],
    // Le fil d'une réponse à un avis, retirée (contrat 2026-12-29-repondre-publiquement-a-un-avis) ; `:about` : « Studio meublé ».
    'reply' => [
        'subject' => 'Votre réponse à l\'avis sur :about a été retirée',
        'alert' => "Motif : :reason.\n\n:rule\n\nElle n'est plus visible sous l'avis. Vous ne pouvez pas en publier une autre pour cet avis.\n\nSi vous pensez qu'il s'agit d'une erreur, répondez-nous dans l'app, onglet Messages.",
        'removed' => "Votre réponse à l'avis sur :about a été retirée : « :reason ».\n\n:rule\n\nElle n'est plus visible sous l'avis. Vous ne pouvez pas en publier une autre pour cet avis.",
        'note' => 'Message de l\'équipe : :note',
        'contest' => 'Si vous pensez qu\'il s\'agit d\'une erreur, répondez ici.',
        'rules' => [
            'behavior' => 'Une réponse reste respectueuse : pas d\'insultes, de menaces ni de discrimination.',
            'fraud' => 'Une réponse ne sert pas à tromper ni à obtenir de l\'argent ou un avantage.',
            'inappropriate' => 'Une réponse ne contient ni propos choquant ou illégal, ni information privée sur le client.',
            'false_info' => 'Une réponse dit les faits tels qu\'ils se sont passés, sans rien inventer.',
            'other' => 'Chaque membre s\'engage à respecter les règles d\'utilisation de Stay.',
        ],
    ],
    'confirm_deletion' => 'Le compte sera fermé et ses réservations à venir annulées.',
    'deactivated_offers' => 'Annonces désactivées par l\'équipe',
    'deleted_offers' => "Annonces supprimées par l'équipe",
    'removed_reviews' => "Avis retirés par l'équipe",
    'removed_replies' => 'Réponses à un avis retirées par l\'équipe',
    // Hors séjours rétablis par l'équipe (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
    'no_shows' => 'Séjours et visites où il n\'est pas venu',
    'no_accesses' => 'Clients qui n\'ont pas pu séjourner chez lui, ou visiter',
    'no_stay_count' => ['stays' => 'Séjours : :total (montré aux membres : :shown)', 'visits' => 'Visites : :total (montré aux membres : :shown)', 'nothing' => 'rien'],
    'reactivate' => 'Réactiver',
    'reactivated' => 'Annonce réactivée.',
    'identifier_blocked' => 'Cet identifiant ne peut pas être utilisé. Pour toute question, écrivez-nous à :contact.',
    'closed_login' => "Ce compte a été fermé par l'équipe. Pour toute question, écrivez-nous à :contact.",
];
