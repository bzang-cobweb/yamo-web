<?php

// "Housing rental" domain (decision 2026-11-18-offres-et-domaines).

return [
    'singular' => 'Angebot',
    'plural' => 'Angebote',
    'mine' => 'Meine Angebote',
    'add' => 'Angebot hinzufügen',
    'request' => 'Anfrage',
    // Louer ou vendre (décision 2026-12-06-contrat-vente) : le choix de l'annonceur, et celui de qui cherche.
    'transaction' => 'Vermieten oder verkaufen',
    'transactions' => ['rent' => 'Vermieten', 'sale' => 'Verkaufen'],
    'search_transaction' => 'Ich möchte',
    'search_transactions' => ['rent' => 'Mieten', 'sale' => 'Kaufen'],
    // À la place du type de location, sur les cartes et la fiche d'une offre à vendre.
    'for_sale' => 'Zu verkaufen',
    'sale_price' => 'Verkaufspreis',
    'negotiable' => 'Verhandelbar',
    'land_title' => 'Grundbuchtitel',
    'yes' => 'Ja',
    'no' => 'Nein',
    'property_type' => 'Art',
    // Type de location (décision 2026-11-20-contrat-type-de-location).
    'rental_type' => 'Art der Vermietung',
    'rental_types' => [
        'long_term' => 'Miete',
        'furnished' => 'Möblierte Vermietung',
        'shared' => 'Wohngemeinschaft',
    ],
    'property_types' => [
        'apartment' => 'Wohnung',
        'house' => 'Haus',
        'studio' => 'Studio',
        'room' => 'Zimmer',
        'land' => 'Grundstück',
    ],
    // Titre dans les listes : « meublé » accordé au type, entre le type et la ville.
    'furnished_words' => [
        'apartment' => 'möbliert',
        'house' => 'möbliert',
        'studio' => 'möbliert',
        'room' => 'möbliert',
        'land' => '',
    ],
    // Unité du loyer : par jour pour un meublé, par mois sinon.
    'price_units' => [
        'day' => 'Tag',
        'month' => 'Monat',
    ],
    // Sous-titre des listes : le nombre de chambres, s'il y en a plus d'une.
    'furnished' => 'Möbliert',
    'surface' => 'Fläche',
    'rooms' => 'Zimmer',
    'rooms_help' => 'Halbe Zimmer sind erlaubt (3,5).',
    'bedrooms' => 'Schlafzimmer',
    'bathrooms' => 'Badezimmer',
    'cameras' => 'Überwachungskameras',
    'free_parking' => 'Kostenloser Parkplatz',
    'borehole' => 'Brunnen',
    'generator' => 'Stromaggregat',
    // Les deux catégories racines des cases (décision 2026-11-25-cases-par-categories).
    'flag_roots' => ['rules' => 'Regeln', 'features' => 'Ausstattung'],
    'available_from' => 'Verfügbar ab',
    'charges' => 'Monatliche Nebenkosten',
    'charges_help' => 'Zusätzlich zur Miete.',
    'deposit_months' => 'Kaution',
    'advance_months' => 'Mietvorauszahlung',
    'months' => 'Monate',
    'deposit' => 'Kaution',
    'price' => 'Miete',
    // Étapes du formulaire de l'app (décision 2026-11-19-contrat-formulaire-etapes-symbole-devise).
    'steps' => [
        'sale_price' => 'Preis',
        'rules' => 'Regeln',
        'informations' => 'Informationen',
        'photos' => 'Fotos',
        'presentation' => 'Vorstellung',
        'price' => 'Preis und Verfügbarkeit',
        'place' => 'Lage',
        'features' => 'Merkmale',
    ],
    // Filtres de la vitrine (décision 2026-11-19-contrat-filtres-vitrine).
    'filters' => [
        'amenities_help' => 'Angebote mit allen gewählten Ausstattungen.',
        'rules_help' => 'Angebote mit allen gewählten Regeln.',
        'any' => 'Alle',
        'furnished' => 'Ja',
        'unfurnished' => 'Nein',
        'bedrooms' => 'Schlafzimmer',
        'bathrooms' => 'Badezimmer',
        'available_from' => 'Frei am',
        'available_from_help' => 'Angebote, die an diesem Datum oder früher verfügbar sind.',
    ],
    // Équipements (décision 2026-11-19-contrat-multiselect-intervalle-equipements).
    'amenities_label' => 'Ausstattung',
    'amenities' => [
        'wifi' => 'WLAN',
        'parking' => 'Parkplatz',
        'free_parking' => 'Kostenloser Parkplatz',
        'air_conditioning' => 'Klimaanlage',
        'hot_water' => 'Warmwasser',
        'generator' => 'Stromaggregat',
        'water_tank' => 'Wassertank / Brunnen',
        'security' => 'Wachdienst / Sicherheit',
        'equipped_kitchen' => 'Ausgestattete Küche',
        'washing_machine' => 'Waschmaschine',
        'iron' => 'Bügeleisen',
        'tv' => 'Fernseher',
        'balcony' => 'Balkon / Terrasse',
        'pool' => 'Schwimmbad',
        'cameras' => 'Überwachungskameras',
    ],
    // Règles et informations pratiques (décision 2026-11-19-contrat-regles-informations).
    'rules' => [
        // Les heures d'un meublé (décision 2026-11-20-heures-arrivee-depart).
        'check_in_from' => 'Anreise ab',
        'check_out_until' => 'Abreise spätestens',
        'documents' => 'Erforderliche Dokumente',
        'document_options' => [
            'id_card' => 'Personalausweis',
            'passport' => 'Reisepass',
            'residence_permit' => 'Aufenthaltstitel',
            'proof_of_income' => 'Einkommensnachweis',
            'guarantor' => 'Bürge',
            'deposit' => 'Kaution',
        ],
        'pets' => 'Haustiere erlaubt',
        'smoking' => 'Rauchen erlaubt',
        'parties' => 'Partys und Veranstaltungen erlaubt',
        'yes' => 'Ja',
        'no' => 'Nein',
    ],
];
