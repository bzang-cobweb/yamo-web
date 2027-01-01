<?php

// Avis sur les annonces (décision 2026-11-19-contrat-avis-annonces).
return [
    'rating' => 'Note',
    'comment' => 'Commentaire',
    'comment_placeholder' => 'Racontez votre expérience',
    'create_title' => 'Donner votre avis',
    'edit_title' => 'Modifier votre avis',
    'save' => 'Publier votre avis',
    'saved' => 'Merci, votre avis est publié.',
    // Pas encore public : l'autre n'a pas donné le sien.
    'saved_pending' => "Avis enregistré. Il sera public après celui de l'autre, ou après le :date.",
    'delete' => 'Supprimer',
    // Son formulaire (décision 2027-01-01-supprimer-avis-formulaire).
    'delete_form' => [
        'title' => 'Supprimer votre avis',
        'again' => 'Votre avis sera supprimé. Vous pourrez en donner un autre jusqu\'au :date.',
        'last' => 'Votre avis sera supprimé. Le délai est passé : vous ne pourrez plus en donner un autre pour ce séjour.',
    ],
    'deleted' => 'Votre avis est supprimé.',
    // Pas encore de séjour ou de visite terminé (décision 2026-11-22-avis-apres-demande-terminee).
    'not_completed' => 'Vous pourrez donner votre avis après un séjour terminé dans ce logement.',
    // Décision 2026-12-06-vente-arbitrages-audit.
    'not_for_sale' => 'On ne donne pas d\'avis sur une annonce à vendre.',
    // Décision 2026-12-02-avis-modifiable-14-jours.
    'edit_expired' => 'Le délai pour donner votre avis est passé.',
    // Retiré par l'équipe (contrat 2026-12-25-moderation-et-delai-des-avis).
    'removed' => "Votre avis a été retiré par l'équipe : vous ne pouvez pas en donner un autre pour ce séjour.",
    'removed_by_team' => "Retiré par l'équipe Stay",
    'view_booking' => 'Voir la réservation',
    // Le bouton de la fiche vers tous les avis (décision 2026-12-29-voir-l-avis).
    'see_all' => "{1} Voir l'avis|[2,*] Voir tous les :count avis",
    // Les deux donnés (décision 2026-12-08-avis-figes-une-fois-les-deux-donnes).
    'locked' => 'Les deux avis sont donnés : ils ne se modifient plus.',
    // La réponse publique de l'annonceur (contrat 2026-12-29-repondre-publiquement-a-un-avis).
    'reply' => [
        'write' => 'Répondre',
        'edit' => 'Modifier ma réponse',
        'mine' => 'Votre réponse',
        'placeholder' => 'Remerciez, expliquez…',
        'help' => 'Publique : tout le monde la lira sous l\'avis.',
        'publish' => 'Publier la réponse',
        'save' => 'Enregistrer',
        'published' => 'Votre réponse est publiée.',
        'saved' => 'Votre réponse est modifiée.',
        'delete' => 'Supprimer',
        'delete_form' => ['title' => 'Supprimer votre réponse', 'again' => 'Votre réponse sera supprimée. Vous pourrez en publier une autre.'],
        'deleted' => 'Votre réponse est supprimée.',
        'removed' => 'Votre réponse a été retirée par l\'équipe : vous ne pouvez pas en publier une autre.',
        'removed_by_team' => 'Retirée par l\'équipe Stay',
        // Au client, par e-mail.
        'notify' => ['subject' => ':author a répondu à votre avis sur « :offer »', 'body' => ':author a répondu à votre avis sur « :offer » (:period). Sa réponse est publique, sous votre avis.'],
    ],
    'resource' => [
        // Un avis signalé (contrat 2027-01-01-signaler-un-avis).
        'reports' => 'Signalements à traiter',
        'reports_count' => '{1} :count signalement|[2,*] :count signalements',
        'singular' => 'avis',
        'plural' => 'Avis',
        'offer' => 'Annonce',
        'author' => 'Auteur',
        'rating' => 'Note',
        'comment' => 'Commentaire',
        'created_at' => 'Date',
        // La page « Avis » et le retrait (contrat 2026-12-25-moderation-et-delai-des-avis).
        'clients' => 'Des clients',
        'owners' => 'Des annonceurs',
        'subject_offer' => 'Annonce',
        'subject_guest' => 'Client noté',
        'state' => 'État',
        'pending' => 'Pas encore public',
        'public' => 'Public',
        'removed' => 'Retiré',
        'country' => 'Pays',
        'from' => 'Depuis le',
        'until' => "Jusqu'au",
        'booking' => 'Réservation',
        'other' => "Avis de l'autre sur ce séjour",
        'none' => 'Pas donné',
        'of_guest' => 'Avis du client',
        'of_owner' => "Avis de l'annonceur",
        'remove' => 'Retirer',
        'remove_help' => "Pour un avis insultant, faux ou qui révèle une information privée ; jamais parce qu'il est négatif. Il ne se lira plus et ne comptera plus dans les notes. Son auteur est prévenu et ne pourra pas en donner un autre.",
        'reason' => 'Motif',
        'reason_help' => "Dit à l'auteur, avec la règle.",
        'note' => "Message à l'auteur",
        'note_help' => "Facultatif, ajouté dans son fil. Ne dites jamais qui s'en est plaint.",
        'removed_done' => 'Avis retiré.',
        'restore' => 'Remettre',
        'restore_help' => "L'avis et la note reviennent tels qu'ils étaient, et son auteur est prévenu.",
        'restored_done' => 'Avis remis.',
        'removed_at' => 'Retiré le',
        'removed_by' => 'Retiré par',
        // La réponse de l'annonceur (contrat 2026-12-29-repondre-publiquement-a-un-avis).
        'reply' => 'Réponse de l\'annonceur',
        'reply_was_removed' => 'Réponse retirée',
        'reply_messages' => 'Messages sur la réponse',
        'reply_remove' => 'Retirer la réponse',
        'reply_remove_help' => 'Pour une réponse insultante, fausse ou qui révèle une information privée. L\'avis reste en place. La réponse ne se lira plus ; l\'annonceur est prévenu et ne pourra pas en publier une autre.',
        'reply_removed_done' => 'Réponse retirée.',
        'reply_restore' => 'Remettre la réponse',
        'reply_restore_help' => 'La réponse revient telle qu\'elle était, et l\'annonceur est prévenu.',
        'reply_restored_done' => 'Réponse remise.',
    ],
    // Le formulaire : l'avis de l'autre déjà donné, à l'aveugle (décision 2026-12-09-avis-formulaire-note).
    'other_given' => 'L\'annonceur a déjà donné son avis : vous le lirez une fois le vôtre envoyé.',
    // « Mes avis » : à donner, donnés, reçus (contrat 2026-12-10-mes-avis).
    'mine' => [
        'title' => 'Avis',
        'advertiser_title' => 'Avis',
        'view' => 'Afficher',
        'empty' => 'Aucun avis pour l\'instant.',
        'count' => '{0} Aucun avis|{1} :count avis|[2,*] :count avis',
        'received_count' => '{0} Aucun avis annonceur|{1} :count avis annonceur|[2,*] :count avis annonceurs',
        'to_give' => 'Avis à donner',
        'given' => 'Vos avis',
        'received' => 'Avis annonceurs',
        // L'annonceur : les avis des membres sur ses annonces (décision 2026-12-10-avis-sur-vos-annonces).
        // « Vos avis » de l'hôte : celui qu'il a noté (décision 2026-12-10-vos-avis-hote-voyageur).
        'received_offers' => 'Avis clients',
        'received_offers_count' => '{0} Aucun avis client|{1} :count avis client|[2,*] :count avis clients',
    ],
    // Le panneau d'un avis (décision 2026-12-10-avis-panneau).
    'show' => [
        'mine' => 'Votre avis',
    ],
    // La règle, sous l'en-tête des panneaux de son avis (décision 2026-12-10-avis-photo-et-regle).
    'rule' => [
        'until' => "Vous avez jusqu'au :date pour donner et modifier votre avis, tant que l'autre n'a pas donné le sien.",
        'last' => "Vous avez jusqu'au :date pour donner votre avis. Une fois envoyé, il ne se modifie plus : les deux avis sont figés.",
    ],
    // Trois jours avant la date limite, au client.
    'reminder' => [
        'subject' => 'Derniers jours pour donner votre avis sur « :offer »',
        'body' => "Vous avez jusqu'au :date pour donner votre avis sur votre séjour à « :offer » (:period).",
        'sms' => ":app : vous avez jusqu'au :date pour donner votre avis sur votre séjour à « :offer ».",
        'sent' => ':count rappel(s) avant la date limite des avis envoyé(s).',
    ],
    // À l'annonceur, au premier avis d'un client (décision 2026-12-25-annonceur-prevenu-d-un-avis) : la note, ou sans elle tant
    // qu'il ne peut pas lire l'avis.
    'notify' => [
        'subject' => 'Nouvel avis sur « :offer »',
        'body' => ':author a donné la note de :rating/5 après son séjour à « :offer » (:period).',
        'body_hidden' => ':author a donné son avis après son séjour à « :offer » (:period). Donnez le vôtre pour le lire.',
        'body_later' => ":author a donné son avis après son séjour à « :offer » (:period). Il s'affichera après le :date.",
        'sms' => ':app : :author a donné la note de :rating/5 après son séjour à « :offer ».',
        'sms_hidden' => ":app : :author a donné son avis après son séjour à « :offer ». Donnez le vôtre dans l'app pour le lire.",
        'sms_later' => ":app : :author a donné son avis après son séjour à « :offer ». Il s'affichera après le :date.",
    ],
];
