<?php

// L'identification d'un compte (décision 2026-11-25-identification).
return [
    'title' => "S'identifier",
    'documents' => "Pièce d'identité",
    'documents_help' => "Des photos lisibles de votre carte d'identité, de votre passeport ou de votre permis de conduire (recto et verso). Seule l'équipe les voit.",
    'add' => 'Ajouter des photos',
    'submit' => 'Envoyer',
    'sent' => "Merci ! L'équipe va vérifier votre pièce d'identité.",
    'not_shared' => 'Nous ne partageons pas ces informations.',
    'country' => 'Pays de délivrance',
    'document_type' => 'Type de pièce',
    'document_types' => [
        'driving_licence' => 'Permis de conduire',
        'passport' => 'Passeport',
        'identity_card' => "Carte d'identité",
    ],
    'subtitle' => [
        'missing' => "Envoyez une pièce d'identité : une fois vérifiée par l'équipe, votre profil sera affiché comme identifié.",
        'identified' => 'Votre compte est identifié depuis le :date. Si vous changez de pièce, elle sera vérifiée de nouveau.',
    ],
    // En cours de vérification : en note (décision 2026-11-29-identification-en-cours-en-note).
    'notice' => [
        'pending' => "Votre pièce d'identité est en cours de vérification par l'équipe.",
    ],
    // L'accord pour la vérification (décision 2026-11-29-consentements).
    'consent' => "J'accepte que l'équipe :app vérifie ma pièce d'identité",
    'consent_help' => "Elle sert uniquement à vérifier votre identité, pour afficher « identifié » sur votre profil et vous permettre de publier des logements. Seule l'équipe :app la voit ; elle n'est jamais montrée aux autres membres. Elle est gardée tant que votre compte existe, puis effacée :days jours après sa suppression.",
    'admin' => [
        'section' => 'Identification',
        'identified_at' => "Date d'identification",
        'country' => 'Pays de délivrance',
        'document_type' => 'Type de pièce',
        'documents' => "Pièces d'identité",
        'no_documents' => 'Aucun document envoyé.',
        'validate' => "Valider l'identité",
        'validated' => 'Identité validée.',
        'revoke' => "Retirer l'identification",
        'revoked' => 'Identification retirée.',
        'identified' => 'Identifié',
        // Le filtre des comptes à vérifier (décision 2026-11-29-filtre-identite-a-verifier).
        'pending_filter' => 'Identité à vérifier',
        // Validées puis retirées par l'utilisateur (décision 2026-11-29-identite-revalidee-et-archivee).
        'archive' => 'Pièces validées précédemment',
    ],
];
