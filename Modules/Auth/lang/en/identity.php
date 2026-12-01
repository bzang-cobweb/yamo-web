<?php

// Account identification (decision 2026-11-25-identification).
return [
    'title' => 'Verify my identity',
    'documents' => 'Identity document',
    'documents_help' => 'Clear photos of your identity card, passport or driving licence (front and back). Only the team sees them.',
    'add' => 'Add photos',
    'submit' => 'Send',
    'sent' => 'Thank you! The team will check your identity document.',
    'not_shared' => "We won't share this information.",
    'country' => 'Issuing country',
    'document_type' => 'Document type',
    'document_types' => [
        'driving_licence' => 'Driving licence',
        'passport' => 'Passport',
        'identity_card' => 'Identity card',
    ],
    'subtitle' => [
        'missing' => 'Send an identity document: once the team has checked it, your profile will show as verified.',
        'identified' => 'Your account has been identified since :date. If you change your document, it will be checked again.',
    ],
    // En cours de vérification : en note (décision 2026-11-29-identification-en-cours-en-note).
    'notice' => [
        'pending' => 'The team is checking your identity document.',
    ],
    // L'accord pour la vérification (décision 2026-11-29-consentements).
    'consent' => 'I agree that the :app team checks my identity document',
    'consent_help' => 'It is only used to verify your identity, to show « identified » on your profile and let you publish offers. Only the :app team sees it; it is never shown to other members. It is kept as long as your account exists, then erased :days days after it is deleted.',
    'admin' => [
        'section' => 'Identification',
        'identified_at' => 'Identification date',
        'country' => 'Issuing country',
        'document_type' => 'Document type',
        'documents' => 'Identity documents',
        'no_documents' => 'No document sent.',
        'validate' => 'Validate identity',
        'validated' => 'Identity validated.',
        'revoke' => 'Remove identification',
        'revoked' => 'Identification removed.',
        'identified' => 'Verified',
        // Le filtre des comptes à vérifier (décision 2026-11-29-filtre-identite-a-verifier).
        'pending_filter' => 'Identity to check',
        // Validées puis retirées par l'utilisateur (décision 2026-11-29-identite-revalidee-et-archivee).
        'archive' => 'Previously validated documents',
    ],
];
