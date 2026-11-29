<?php

return [
    'title' => 'Application',
    'navigation_group' => 'Paramètres',
    'sections' => [
        'home' => "Accueil de l'app",
        'general' => 'Présentation',
        'payment' => 'Paiement',
        'users' => 'Utilisateurs',
        'partners' => 'Partenaires',
    ],
    'description' => 'Description',
    'payment_required' => 'Appliquer le paiement pour les propriétaires',
    'partner_notify_user' => 'Compte prévenu des demandes de partenaire',
    'partner_payment_required' => 'Appliquer le paiement pour les partenaires',
    'minimum_age' => 'Âge minimum',
    'default_role' => 'Rôle des nouveaux comptes',
    'years' => 'ans',
    'home_offers_per_city' => 'Offres par ville',
    'home_partners' => 'Partenaires affichés',
    'home_featured' => 'Offres « À la une »',
    'help' => [
        'partner_notify_user' => "Ce compte du back-office reçoit une notification à chaque ajout ou modification d'un partenaire depuis l'app. Vide : personne.",
        'partner_payment_required' => "Coché, un partenaire n'est plus visible dans l'app après sa date « Expire le » ; sans date, il n'est pas visible. Décoché, la date est ignorée.",
        'home_count' => "Tirés au hasard à chaque affichage de l'accueil. Vide : 10.",
        'home_featured' => "De 2 à 4, en haut de l'accueil. Paiement appliqué : seules les offres en vedette, tirées au hasard. Sinon, les vedettes d'abord, complétées par les offres les mieux notées et les plus récentes. Vide : 2.",
        'description' => "Présentation de l'application sur la page d'accueil, une par langue.",
        'payment_required' => "Coché, une offre n'est plus visible des autres après sa date « Payé jusqu'au » ; sans date, elle n'est pas visible. Son auteur la voit toujours.",
        'minimum_age' => "Renseigné, la date de naissance devient obligatoire à l'inscription et dans les informations personnelles, et doit donner au moins cet âge. Vide : pas de limite.",
        'default_role' => "Donné à chaque compte créé depuis l'app. Les rôles qui ouvrent le back-office ne sont pas proposés. Vide : member.",
    ],
];
