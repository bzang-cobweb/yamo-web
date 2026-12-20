<?php

return [
    'singular' => 'permission',
    'plural' => 'permissions',
    'title' => 'Permissions',
    'name' => 'Nom',
    'label' => 'Description',
    'no_roles' => 'Aucun rôle',
    'sections' => [
        'general' => 'Informations',
    ],
    'names' => [
        'admin' => [
            'access' => 'Accéder au back-office',
        ],
        'users' => [
            'view' => 'Voir les utilisateurs',
            'create' => 'Créer des utilisateurs',
            'update' => 'Modifier les utilisateurs',
            'delete' => 'Supprimer des utilisateurs',
        ],
        'roles' => [
            'view' => 'Voir les rôles',
            'create' => 'Créer des rôles',
            'update' => 'Modifier les rôles',
            'delete' => 'Supprimer des rôles',
        ],
        'permissions' => [
            'view' => 'Voir les permissions',
        ],
        'countries' => [
            'view' => 'Voir les pays',
            'create' => 'Créer des pays',
            'update' => 'Modifier les pays',
            'delete' => 'Supprimer des pays',
        ],
        'regions' => [
            'view' => 'Voir les régions',
            'create' => 'Créer des régions',
            'update' => 'Modifier les régions',
            'delete' => 'Supprimer des régions',
        ],
        'addresses' => [
            'view' => 'Voir les adresses',
            'create' => 'Créer des adresses',
            'update' => 'Modifier les adresses et les rattacher aux comptes',
            'delete' => 'Supprimer des adresses',
        ],
        'offers' => [
            'view' => 'Voir les annonces',
            'create' => 'Créer des annonces',
            'update' => 'Modifier les annonces et les catégories',
            'delete' => 'Supprimer des annonces',
        ],
        'offer_reviews' => [
            'view' => 'Voir les avis sur les annonces',
            'delete' => 'Supprimer des avis sur les annonces',
        ],
        'partners' => [
            'view' => 'Voir les partenaires',
            'create' => 'Créer des partenaires',
            'update' => 'Modifier les partenaires',
            'delete' => 'Supprimer des partenaires',
        ],
        'subscriptions' => [
            'view' => 'Voir les abonnements',
            'update' => 'Valider ou refuser les paiements des abonnements',
        ],
        'settings' => [
            'update' => 'Modifier les réglages de l\'application',
        ],
        'conversations' => [
            'view_reported' => 'Lire les conversations entre un membre signalé et l\'auteur du signalement',
        ],
    ],
];
