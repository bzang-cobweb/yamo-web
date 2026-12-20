<?php

// Textes de l'app pour les partenaires, servis par GET /api/v1/messages (App\Support\MobileMessages).

return [
    'partners' => [
        // La page d'un partenaire (décision 2026-11-23-partenaires-liste-detail).
        'visit' => 'Visiter le site',
        // Le contact sur sa page (décision 2026-11-24-partenaire-contact).
        'email' => 'E-mail',
        'phone' => 'Téléphone',
        'unavailable' => "Ce partenaire n'est plus disponible.",
        // Le titre de la page des membres d'un partenaire, comme le lien de « Mes partenaires » (décision 2026-11-27-mes-partenaires-membres).
        'members' => 'Membres',
        // La ligne « Vues » du tableau de la fiche (décision 2026-11-27-fiche-ligne-vues).
        'views' => 'Vues',
        // Le panneau « Statistiques » de la fiche : vues et clics (décision 2026-11-27-fiche-statistiques).
        'statistics' => 'Statistiques',
        // Le carrousel de l'accueil, sur 30 jours (décision 2026-12-20-statistiques-carrousel-partenaires).
        // Le total, puis les 30 derniers jours, pas 7 (« je ne veux pas la statistique sur 7 jours ») (décision 2026-12-20-statistiques-partenaires-par-jour).
        'recent' => ':total au total · :month sur 30 jours',
        'home_stats' => "Carrousel de l'accueil sur 30 jours",
        'appearances' => '{0} Aucune apparition|{1} :count apparition|[2,*] :count apparitions',
        'openings' => '{0} aucune ouverture|{1} :count ouverture|[2,*] :count ouvertures',
        'clicks' => 'Clics',
        // La recherche de la liste des membres (décision 2026-11-27-membres-recherche).
        'members_search' => 'Rechercher un membre',
        'members_none' => 'Aucun membre trouvé.',
        // L'interrupteur du panneau d'un membre (décision 2026-11-27-membre-administrateur).
        'admin' => 'Administrateur',
        // Retirer un membre, depuis son panneau (décision 2026-11-27-membre-retirer).
        'member_remove' => 'Retirer membre',
        'member_remove_confirm' => 'Retirer ce membre du groupe ?',
        'member_removed' => 'Membre retiré.',
        // Le titre de la bande des partenaires, sur l'accueil (décision 2026-11-23-module-partenaires).
        'title' => 'Partenaires',
    ],
];
