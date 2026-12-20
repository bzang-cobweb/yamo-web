<?php

return [
    'singular' => 'permission',
    'plural' => 'permissions',
    'title' => 'Permissions',
    'name' => 'Name',
    'label' => 'Description',
    'no_roles' => 'No role',
    'sections' => [
        'general' => 'Details',
    ],
    'names' => [
        'admin' => [
            'access' => 'Access the back office',
        ],
        'users' => [
            'view' => 'View users',
            'create' => 'Create users',
            'update' => 'Edit users',
            'delete' => 'Delete users',
        ],
        'roles' => [
            'view' => 'View roles',
            'create' => 'Create roles',
            'update' => 'Edit roles',
            'delete' => 'Delete roles',
        ],
        'permissions' => [
            'view' => 'View permissions',
        ],
        'countries' => [
            'view' => 'View countries',
            'create' => 'Create countries',
            'update' => 'Edit countries',
            'delete' => 'Delete countries',
        ],
        'regions' => [
            'view' => 'View regions',
            'create' => 'Create regions',
            'update' => 'Edit regions',
            'delete' => 'Delete regions',
        ],
        'addresses' => [
            'view' => 'View addresses',
            'create' => 'Create addresses',
            'update' => 'Edit addresses and link them to accounts',
            'delete' => 'Delete addresses',
        ],
        'offers' => [
            'view' => 'View offers',
            'create' => 'Create offers',
            'update' => 'Edit offers and categories',
            'delete' => 'Delete offers',
        ],
        'offer_reviews' => [
            'view' => 'View offer reviews',
            'delete' => 'Delete offer reviews',
        ],
        'partners' => [
            'view' => 'View partners',
            'create' => 'Create partners',
            'update' => 'Edit partners',
            'delete' => 'Delete partners',
        ],
        'subscriptions' => [
            'view' => 'View subscriptions',
            'update' => 'Validate or refuse subscription payments',
        ],
        'settings' => [
            'update' => 'Edit the application settings',
        ],
        'conversations' => [
            'view_reported' => 'Read conversations between a reported member and the reporter',
        ],
    ],
];
