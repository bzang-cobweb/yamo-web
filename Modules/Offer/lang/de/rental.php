<?php

// "Housing rental" domain (decision 2026-11-18-offres-et-domaines).

return [
    'singular' => 'Angebot',
    'plural' => 'Angebote',
    'mine' => 'Meine Angebote',
    'add' => 'Angebot hinzufügen',
    'request' => 'Buchung',
    // Sous le type d'offre d'une offre déjà publiée (décision 2026-12-06-vente-type-offre).
    'fixed_once_published' => 'Ein veröffentlichter Verkauf bleibt ein Verkauf.',
    'rent_once_published' => 'Eine veröffentlichte Vermietung wird kein Verkauf.',
    'sale_price' => 'Verkaufspreis',
    'negotiable' => 'Verhandelbar',
    'land_title' => 'Grundbuchtitel',
    'yes' => 'Ja',
    'no' => 'Nein',
    'property_type' => 'Objekt',
    // Transaction, ex-type de location (décisions 2026-11-20-contrat-type-de-location, 2026-12-06-vente-type-offre et 2026-12-06-libelle-transaction).
    'rental_type' => 'Transaktion',
    'rental_types' => [
        'long_term' => 'Miete',
        'furnished' => 'Möblierte Vermietung',
        'shared' => 'Wohngemeinschaft',
        'sale' => 'Verkauf',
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
    'max_guests' => 'Maximale Gästezahl',
    'max_guests_help' => 'Kinder eingeschlossen.',
    'bathrooms' => 'Badezimmer',
    'kitchens' => 'Küchen',
    'cameras' => 'Überwachungskameras',
    'free_parking' => 'Kostenloser Parkplatz',
    'borehole' => 'Brunnen',
    'generator' => 'Stromaggregat',
    // Les deux catégories racines des cases (décision 2026-11-25-cases-par-categories).
    'flag_roots' => ['rules' => 'Regeln', 'features' => 'Ausstattung'],
    'available_from' => 'Verfügbar ab',
    // La date arrivée (décision 2027-01-02-saisie-d-une-annonce).
    'available' => 'Verfügbar',
    'available_now' => 'Sofort',
    'charges' => 'Monatliche Nebenkosten',
    'charges_help' => 'Zusätzlich zur Miete.',
    'deposit_months' => 'Kaution',
    'advance_months' => 'Mietvorauszahlung',
    'months' => 'Monate',
    // Durée minimum d'un séjour meublé (décision 2026-12-11-duree-minimum-et-prevenance).
    'days' => 'Tage',
    // Réductions à la semaine et au mois (décision 2026-12-11-reductions-semaine-mois).
    'weekly_discount' => 'Wochenrabatt',
    'weekly_discount_help' => 'Für einen Aufenthalt ab 7 Tagen, in Prozent.',
    'monthly_discount' => 'Monatsrabatt',
    'monthly_discount_help' => 'Für einen Aufenthalt ab 28 Tagen, in Prozent.',
    'monthly_discount_too_low' => 'Der Monatsrabatt muss mindestens :percent % betragen, wie der Wochenrabatt. Leer lassen, um denselben anzuwenden.',
    'days_count' => '{1} 1 Tag|[2,*] :count Tage',
    'min_days' => 'Mindestaufenthalt',
    'min_days_help' => 'Leer lassen für 1 Tag.',
    // La règle d'annulation d'un séjour (décision 2026-12-25-regle-d-annulation-en-jours).
    'cancel_days' => 'Stornierung',
    'cancel_days_help' => 'Bis wie viele Tage vor der Ankunft der Gast noch stornieren kann.',
    'cancel_days_value' => '{1} Bis 1 Tag vor der Ankunft|[2,*] Bis :count Tage vor der Ankunft',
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
        'check_in' => 'Anreise',
        'check_out' => 'Abreise',
        'check_out_help' => 'Angebote, die an diesen Daten frei sind.',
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
    // Les instructions d'arrivée, privées (décision 2026-12-10-instructions-d-arrivee).
    'arrival_instructions' => 'Anreisehinweise',
    'arrival_instructions_help' => 'Zugang, Schlüssel, Türcode, Ansprechpartner… Nur dem Gast angezeigt, sobald seine Buchung angenommen ist.',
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
