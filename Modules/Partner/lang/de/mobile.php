<?php

// Textes de l'app pour les partenaires, servis par GET /api/v1/messages (App\Support\MobileMessages).

return [
    'partners' => [
        // La page d'un partenaire (décision 2026-11-23-partenaires-liste-detail).
        'visit' => 'Website besuchen',
        // Le contact sur sa page (décision 2026-11-24-partenaire-contact).
        'email' => 'E-Mail',
        'phone' => 'Telefon',
        'unavailable' => 'Dieser Partner ist nicht mehr verfügbar.',
        // Le titre de la page des membres d'un partenaire, comme le lien de « Mes partenaires » (décision 2026-11-27-mes-partenaires-membres).
        'members' => 'Mitglieder',
        // La ligne « Vues » du tableau de la fiche (décision 2026-11-27-fiche-ligne-vues).
        'views' => 'Aufrufe',
        // Le panneau « Statistiques » de la fiche : vues et clics (décision 2026-11-27-fiche-statistiques).
        'statistics' => 'Statistiken',
        // Le carrousel de l'accueil, sur 30 jours (décision 2026-12-20-statistiques-carrousel-partenaires).
        // Le total, puis les 30 derniers jours, pas 7 (« je ne veux pas la statistique sur 7 jours ») (décision 2026-12-20-statistiques-partenaires-par-jour).
        'recent' => ':total insgesamt · :month in 30 Tagen',
        'home_stats' => 'Startseiten-Karussell in 30 Tagen',
        // Apparitions : tiré dans le carrousel, vu ou non ; puis ses vues, en milieu de ligne (décision 2026-12-20-apparitions-et-vues).
        'drawn' => '{0} Keine Einblendung|{1} :count Einblendung|[2,*] :count Einblendungen',
        'seen' => '{0} keine Ansicht|{1} :count Ansicht|[2,*] :count Ansichten',
        // « Vues » plutôt qu'« apparitions » (« faire pareil pour apparition en vues »).
        'appearances' => '{0} Keine Ansicht|{1} :count Ansicht|[2,*] :count Ansichten',
        // « Clics » plutôt qu'« ouvertures » (« renommer ouvertures en clics »).
        'openings' => '{0} kein Klick|{1} :count Klick|[2,*] :count Klicks',
        'clicks' => 'Klicks',
        // La recherche de la liste des membres (décision 2026-11-27-membres-recherche).
        'members_search' => 'Mitglied suchen',
        'members_none' => 'Keine Mitglieder gefunden.',
        // L'interrupteur du panneau d'un membre (décision 2026-11-27-membre-administrateur).
        'admin' => 'Administrator',
        // Retirer un membre, depuis son panneau (décision 2026-11-27-membre-retirer).
        'member_remove' => 'Mitglied entfernen',
        'member_remove_confirm' => 'Dieses Mitglied aus der Gruppe entfernen?',
        'member_removed' => 'Mitglied entfernt.',
        // Le titre de la bande des partenaires, sur l'accueil (décision 2026-11-23-module-partenaires).
        'title' => 'Partner',
    ],
];
