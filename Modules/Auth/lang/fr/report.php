<?php

// Signaler un membre (décision 2026-12-20-signaler-un-membre).
return [
    'link' => 'Signaler',
    'title' => 'Signaler',
    'description' => "Dites-nous ce qui ne va pas : l'équipe examinera ce profil. Le membre ne saura pas que vous l'avez signalé.",
    'reason' => 'Motif',
    'reasons' => [
        'behavior' => 'Comportement inapproprié',
        'fraud' => 'Fraude ou arnaque',
        'inappropriate' => 'Contenu inapproprié',
        'other' => 'Autre',
    ],
    'message' => 'Message',
    'message_help' => 'Ce qui s\'est passé, pour aider l\'équipe.',
    'submit' => 'Envoyer le signalement',
    'sent' => 'Merci, votre signalement a été transmis à l\'équipe.',
    // Le back-office.
    'singular' => 'Signalement',
    'plural' => 'Signalements',
    'reporter' => 'Signalé par',
    'reported' => 'Membre signalé',
    'created_at' => 'Le',
    'status' => 'Statut',
    'pending' => 'À traiter',
    'handled' => 'Traité',
    'handle' => 'Marquer traité',
    'handled_at' => 'Traité le',
    // La suite donnée (contrat 2026-12-20-suspension-et-suite-des-signalements).
    'action' => 'Mesure prise',
    'note' => 'Note interne',
    'note_help' => 'Facultative : ce qui a été vérifié, décidé.',
    'note_suspension_help' => 'Facultative : elle sert aussi de motif à la suspension du compte.',
    'handled_done' => 'Signalement traité.',
    'suspension_from_report' => 'Signalement : :reason',
    'others' => 'Autres signalements de ce membre',
    'others_count' => '{0} Aucun|{1} :count autre signalement|[2,*] :count autres signalements',
    'actions' => [
        'none' => 'Aucune',
        'warning' => 'Avertissement',
        'content_removed' => 'Contenu retiré',
        'suspended' => 'Compte suspendu',
        'deleted' => 'Compte supprimé',
    ],
];
