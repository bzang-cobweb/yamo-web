<?php

// La page publique d'un membre (décision 2026-11-19-page-membre).

return [
    'title' => 'Profile',
    // Une ligne des informations (décision 2026-12-07-page-membre-depuis).
    'since_label' => 'Since',
    'city' => 'City',
    'country' => 'Country',
    'birth_year' => 'Year of birth',
    'stays' => 'Stays',
    // Son téléphone, à l'autre partie d'une réservation acceptée (décision 2026-12-19-telephone-sans-email).
    'phone' => 'Phone',
    // Les deux notes du membre (décisions 2026-12-07-noter-le-membre et 2026-12-12-notes-client-annonceur).
    'guest_rating' => 'Rating as a client',
    'host_rating' => 'Rating as an advertiser',
    // Ses biens, en carrousel puis en liste (décision 2026-12-07-afficher-mes-biens).
    'offers' => 'Listings',
    'offers_empty' => 'No published property.',
    // Le client en une ligne, dans « Accepter » et « Refuser » (décision 2026-12-10-repondre-profil-client).
    'summary_rating' => 'Client rating :rating',
    'summary_stays' => '{0} No stays|{1} :count stay|[2,*] :count stays',
    'summary_identified' => 'Identified',
    'summary_since' => 'Member since :date',
    // Dans le panneau d'un membre, vers sa page (« ajoute le lien voir le profil dans le panneau »).
    'view_profile' => 'View profile',
];
