<?php

// Confidentialité du profil (décision 2026-11-27-confidentialite).
return [
    'visibility' => [
        'title' => 'Visibilité',
        'label' => 'Qui peut voir mon profil',
        'help' => "Membres identifiés : ceux dont l'équipe a vérifié la pièce d'identité. Seulement mes échanges : les membres à qui vous avez écrit ou envoyé une demande, et ceux à qui vous avez répondu ou dont vous avez accepté la demande. Ceux-là voient toujours votre profil.",
        'show_photo' => 'Afficher ma photo de profil',
        'show_photo_help' => 'Aux membres qui peuvent voir votre profil, et à côté de votre nom dans leurs notifications.',
        'show_description' => 'Afficher ma description',
        'show_description_help' => 'Sur votre profil, aux membres qui peuvent le voir.',
        'show_offers' => 'Afficher mes biens',
        'show_offers_help' => 'Vos biens publiés, sur votre profil.',
        'options' => [
            'anyone' => 'Tout le monde sur :app',
            'identified' => 'Les membres identifiés',
            'connections' => 'Seulement mes échanges',
        ],
    ],
    'reviews' => [
        'label' => 'Afficher mon pays, ma région et ma ville',
        'help' => 'Sous vos avis, à côté de votre prénom.',
    ],
    'data' => [
        'title' => 'Mes données',
        'subtitle' => 'Nous préparons un fichier de vos données (JSON) et l\'envoyons à votre adresse e-mail vérifiée. Un code vous est d\'abord envoyé pour confirmer la demande.',
        'submit' => 'Demander mes données',
        'sent' => 'Vos données ont été envoyées par e-mail.',
        'no_verified_email' => 'Vérifiez d\'abord votre adresse e-mail : vos données ne sont envoyées qu\'à une adresse vérifiée.',
        'mail' => [
            'subject' => 'Vos données :app',
            'intro' => 'Vous trouverez en pièce jointe les données de votre compte :app, au format JSON.',
            'ignore' => 'Si vous n\'êtes pas à l\'origine de cette demande, changez d\'adresse e-mail depuis votre profil et contactez-nous.',
        ],
    ],
];
