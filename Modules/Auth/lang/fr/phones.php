<?php

// « Numéros supplémentaires » (décisions 2026-11-27-plusieurs-numeros, 2026-11-29-numero-et-numeros-supplementaires).
return [
    'title' => 'Numéros supplémentaires',
    'list' => [
        'create' => 'Ajouter un numéro',
        'verify' => 'Vérifier',
        'not_verified' => 'non vérifié',
        'make_primary' => 'Rendre principal',
        'make_primary_confirm' => 'Utiliser ce numéro pour vous connecter et recevoir vos codes ? Le numéro principal actuel restera dans vos numéros.',
        'made_primary' => 'Numéro principal changé.',
        'remove' => 'Retirer',
        'remove_confirm' => 'Retirer ce numéro ?',
        'removed' => 'Numéro retiré.',
        // Depuis la carte : un code au numéro, puis vérifié ou supprimé (décision 2026-11-28-numeros-depuis-les-cartes).
        'delete' => 'Supprimer',
        'verified' => 'Numéro vérifié.',
    ],
    'form' => [
        'title' => 'Ajouter un numéro',
        'phone' => 'Numéro',
        'help' => 'Un code vous sera envoyé par SMS à ce numéro.',
        'saved' => 'Numéro ajouté.',
    ],
    'errors' => [
        'primary' => "C'est déjà votre numéro principal.",
        'duplicate' => 'Ce numéro est déjà dans vos numéros.',
    ],
    'verified_at' => 'Vérifié le',
    'added_at' => 'Ajouté le',
];
