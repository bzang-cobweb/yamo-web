<?php

// Textes de l'app pour les partenaires, servis par GET /api/v1/messages (App\Support\MobileMessages).

return [
    'partners' => [
        // La page d'un partenaire (décision 2026-11-23-partenaires-liste-detail).
        'visit' => 'Visit the website',
        // Le contact sur sa page (décision 2026-11-24-partenaire-contact).
        'email' => 'Email',
        'phone' => 'Phone',
        'unavailable' => 'This partner is no longer available.',
        // Le titre de la page des membres d'un partenaire, comme le lien de « Mes partenaires » (décision 2026-11-27-mes-partenaires-membres).
        'members' => 'Members',
        // La ligne « Vues » du tableau de la fiche (décision 2026-11-27-fiche-ligne-vues).
        'views' => 'Views',
        // Le panneau « Statistiques » de la fiche : vues et clics (décision 2026-11-27-fiche-statistiques).
        'statistics' => 'Statistics',
        // Le carrousel de l'accueil, sur 30 jours (décision 2026-12-20-statistiques-carrousel-partenaires).
        // Le total, puis les 30 derniers jours, pas 7 (« je ne veux pas la statistique sur 7 jours ») (décision 2026-12-20-statistiques-partenaires-par-jour).
        'recent' => ':total in total · :month over 30 days',
        'home_stats' => 'Home carousel over 30 days',
        // Apparitions : tiré dans le carrousel, vu ou non ; puis ses vues, en milieu de ligne (décision 2026-12-20-apparitions-et-vues).
        'drawn' => '{0} No appearances|{1} :count appearance|[2,*] :count appearances',
        'seen' => '{0} no views|{1} :count view|[2,*] :count views',
        // « Vues » plutôt qu'« apparitions » (« faire pareil pour apparition en vues »).
        'appearances' => '{0} No view|{1} :count view|[2,*] :count views',
        // « Clics » plutôt qu'« ouvertures » (« renommer ouvertures en clics »).
        'openings' => '{0} no click|{1} :count click|[2,*] :count clicks',
        'clicks' => 'Clicks',
        // La recherche de la liste des membres (décision 2026-11-27-membres-recherche).
        'members_search' => 'Search members',
        'members_none' => 'No members found.',
        // L'interrupteur du panneau d'un membre (décision 2026-11-27-membre-administrateur).
        'admin' => 'Administrator',
        // Retirer un membre, depuis son panneau (décision 2026-11-27-membre-retirer).
        'member_remove' => 'Remove member',
        'member_remove_confirm' => 'Remove this member from the group?',
        'member_removed' => 'Member removed.',
        // Le titre de la bande des partenaires, sur l'accueil (décision 2026-11-23-module-partenaires).
        'title' => 'Partners',
    ],
];
