<?php

return [
    'singular' => 'pays',
    'plural' => 'pays',
    'title' => 'Pays',
    'code' => 'Code ISO',
    'name' => 'Nom',
    'label' => 'Pays',
    'native_name' => 'Nom natif',
    'region_label' => 'Nom des régions',
    'dial_code' => 'Indicatif',
    'currency' => 'Devise',
    'timezone' => 'Fuseau horaire',
    'required' => 'Choisissez un pays.',
    'active' => 'Actif',
    'regions_count' => 'Régions',
    'sections' => [
        'general' => 'Informations',
    ],
    'help' => [
        'currency' => 'Code ISO 4217, par exemple XAF ou CHF : la devise des annonces de ce pays.',
        'timezone' => "Par exemple Africa/Douala : « aujourd'hui » pour les annonces de ce pays (dates de réservation).",
        'code' => 'Code ISO 3166-1 alpha-2, par exemple CH.',
        'native_name' => 'Nom du pays dans sa langue, par exemple Deutschland.',
        'region_label' => 'Canton, District, État… : le libellé du champ et du filtre de la région. Vide : « Région ».',
        'dial_code' => 'Avec le « + », par exemple +41.',
    ],
    // Décision 2026-11-19-pays-obligatoire-annonce.
    'delete_in_use' => 'Ce pays a encore des annonces : il ne peut pas être supprimé.',
];
