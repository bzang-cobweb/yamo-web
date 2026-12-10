<?php

// Reviews on offers (decision 2026-11-19-contrat-avis-offres).
return [
    'rating' => 'Bewertung',
    'comment' => 'Kommentar',
    'comment_placeholder' => 'Erzählen Sie anderen von Ihren Erfahrungen',
    'create_title' => 'Bewertung schreiben',
    'edit_title' => 'Ihre Bewertung bearbeiten',
    'save' => 'Bewertung veröffentlichen',
    'saved' => 'Danke, Ihre Bewertung ist veröffentlicht.',
    'delete' => 'Ihre Bewertung löschen',
    'delete_confirm' => 'Ihre Bewertung zu diesem Angebot löschen?',
    'deleted' => 'Ihre Bewertung ist gelöscht.',
    // Pas encore de séjour ou de visite terminé (décision 2026-11-22-avis-apres-demande-terminee).
    'not_completed' => 'Sie können dieses Angebot nach einem abgeschlossenen Aufenthalt bewerten.',
    // Décision 2026-12-06-vente-arbitrages-audit.
    'not_for_sale' => 'Angebote zum Verkauf können nicht bewertet werden.',
    // Décision 2026-12-02-avis-modifiable-14-jours.
    'edit_expired' => 'Die Frist zum Ändern Ihrer Bewertung ist abgelaufen.',
    // Les deux donnés (décision 2026-12-08-avis-figes-une-fois-les-deux-donnes).
    'locked' => 'Beide Bewertungen sind abgegeben: sie können nicht mehr geändert werden.',
    'own_offer' => 'Sie können Ihr eigenes Angebot nicht bewerten.',
    'resource' => [
        'singular' => 'Bewertung',
        'plural' => 'Bewertungen',
        'offer' => 'Angebot',
        'author' => 'Verfasser',
        'rating' => 'Bewertung',
        'comment' => 'Kommentar',
        'created_at' => 'Datum',
    ],
    // Le formulaire : l'avis de l'autre déjà donné, à l'aveugle (décision 2026-12-09-avis-formulaire-note).
    'other_given' => 'Der Gastgeber hat seine Bewertung bereits abgegeben: Sie lesen sie, sobald Ihre gesendet ist.',
    // « Mes avis » : à donner, donnés, reçus (contrat 2026-12-10-mes-avis).
    'mine' => [
        'title' => 'Bewertungen',
        'advertiser_title' => 'Bewertungen',
        'view' => 'Anzeigen',
        'empty' => 'Noch keine Bewertungen.',
        'count' => '{0} Keine Bewertungen|{1} :count Bewertung|[2,*] :count Bewertungen',
        'received_count' => '{0} Keine Bewertungen über Sie|{1} :count Bewertung über Sie|[2,*] :count Bewertungen über Sie',
        'to_give' => 'Offene Bewertungen',
        'given' => 'Ihre Bewertungen',
        'received' => 'Über Sie',
        // L'annonceur : les avis des membres sur ses offres (décision 2026-12-10-avis-sur-vos-offres).
        // « Vos avis » de l'hôte : celui qu'il a noté (décision 2026-12-10-vos-avis-hote-voyageur).
        'given_about' => 'Ihre Bewertung von :name',
        'received_offers' => 'Über Ihre Angebote',
        'received_offers_count' => '{0} Keine Bewertungen Ihrer Angebote|{1} :count Bewertung Ihrer Angebote|[2,*] :count Bewertungen Ihrer Angebote',
    ],
    // Le panneau d'un avis (décision 2026-12-10-avis-panneau).
    'show' => [
        'mine' => 'Ihre Bewertung',
    ],
    // La règle, sous l'en-tête des panneaux de son avis (décision 2026-12-10-avis-photo-et-regle).
    'rule' => [
        'create' => '{1} Sie können sie :count Tag lang bearbeiten, solange der Gastgeber seine nicht abgegeben hat.|[2,*] Sie können sie :count Tage lang bearbeiten, solange der Gastgeber seine nicht abgegeben hat.',
        'until' => 'Bearbeitbar bis :date, solange der Gastgeber seine nicht abgegeben hat.',
        'owner' => 'Einmal gesendet, ist sie nicht mehr änderbar: Beide Bewertungen sind festgeschrieben.',
    ],
];
