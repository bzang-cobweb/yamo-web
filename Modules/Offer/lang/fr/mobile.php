<?php

// Textes de l'app pour les annonces, servis par GET /api/v1/messages
// (App\Support\MobileMessages). Variables au format :name.

return [
    // L'accueil : « Voir tout » d'une ville ouvre la recherche filtrée sur elle (décision 2026-11-23-accueil-voir-tout).
    'home' => [
        'seeAll' => 'Voir tout',
        // Le bloc en haut de l'accueil (décision 2026-11-25-bloc-a-la-une).
        'featured' => 'À la une',
    ],
    'offer' => [
        'unavailable' => "Cette annonce n'est plus disponible.",
        'publishedOn' => 'Publiée le :date',
        'photoPosition' => ':current / :total',
        'details' => 'Caractéristiques',
        'rules' => 'Règles',
        'description' => 'Description',
        // La description repliée à quelques lignes (décision 2026-11-22-description-voir-plus).
        'more' => 'Voir plus',
        // Indications sur l'adresse, après la description (décision 2026-11-19-fiche-annonce-ordre).
        'location' => 'Localisation',
        // Avis (décision 2026-11-19-contrat-avis-annonces).
        // Liste complète des avis (décision 2026-11-19-nuit-tous-les-avis).
        'allReviews' => 'Voir tous les :count avis',
        'reviews' => 'Avis',
        'noReviews' => 'Aucun avis pour le moment.',
        'writeReview' => 'Donner votre avis',
        'editReview' => 'Modifier votre avis',
        'signInToReview' => 'Connectez-vous pour donner votre avis.',
        // Le lien vers la fiche, sous les lignes d'une demande (décision 2026-11-20-lignes-demande).
        'view' => 'Voir l\'annonce',
    ],
    // La page d'un membre qui ne s'ouvre plus, compte suspendu (contrat 2026-12-20-suspension-et-suite-des-signalements).
    'member' => [
        'unavailable' => "Ce profil n'est plus disponible.",
    ],
];
