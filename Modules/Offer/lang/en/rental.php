<?php

// "Housing rental" domain (decision 2026-11-18-offres-et-domaines).

return [
    'singular' => 'Offer',
    'plural' => 'Offers',
    'mine' => 'My offers',
    'add' => 'Add an offer',
    'request' => 'Booking',
    // Sous le type d'offre d'une offre déjà publiée (décision 2026-12-06-vente-type-offre).
    'fixed_once_published' => 'A published sale stays a sale.',
    'rent_once_published' => 'A published rental cannot become a sale.',
    'sale_price' => 'Sale price',
    'negotiable' => 'Negotiable',
    'land_title' => 'Land title',
    'yes' => 'Yes',
    'no' => 'No',
    'property_type' => 'Property',
    // Transaction, ex-type de location (décisions 2026-11-20-contrat-type-de-location, 2026-12-06-vente-type-offre et 2026-12-06-libelle-transaction).
    'rental_type' => 'Transaction',
    'rental_types' => [
        'long_term' => 'Rental',
        'furnished' => 'Furnished rental',
        'shared' => 'Flat share',
        'sale' => 'Sale',
    ],
    'property_types' => [
        'apartment' => 'Apartment',
        'house' => 'House',
        'studio' => 'Studio',
        'room' => 'Room',
        'land' => 'Land',
    ],
    // Titre dans les listes : « meublé » accordé au type, entre le type et la ville.
    'furnished_words' => [
        'apartment' => 'furnished',
        'house' => 'furnished',
        'studio' => 'furnished',
        'room' => 'furnished',
        'land' => '',
    ],
    // Unité du loyer : par jour pour un meublé, par mois sinon.
    'price_units' => [
        'day' => 'day',
        'month' => 'month',
    ],
    // Sous-titre des listes : le nombre de chambres, s'il y en a plus d'une.
    'furnished' => 'Furnished',
    'surface' => 'Area',
    'rooms' => 'Rooms',
    'rooms_help' => 'Half rooms are allowed (3.5).',
    'bedrooms' => 'Bedrooms',
    'bathrooms' => 'Bathrooms',
    'kitchens' => 'Kitchens',
    'cameras' => 'Security cameras',
    'free_parking' => 'Free parking',
    'borehole' => 'Borehole',
    'generator' => 'Generator',
    // Les deux catégories racines des cases (décision 2026-11-25-cases-par-categories).
    'flag_roots' => ['rules' => 'Rules', 'features' => 'Amenities'],
    'available_from' => 'Available from',
    'charges' => 'Monthly charges',
    'charges_help' => 'On top of the rent.',
    'deposit_months' => 'Deposit',
    'advance_months' => 'Rent in advance',
    'months' => 'months',
    // Durée minimum et délai de prévenance d'un meublé (décision 2026-12-11-duree-minimum-et-prevenance).
    'days' => 'days',
    // Réductions à la semaine et au mois (décision 2026-12-11-reductions-semaine-mois).
    'weekly_discount' => 'Weekly discount',
    'weekly_discount_help' => 'For a stay of 7 days or more, in percent.',
    'monthly_discount' => 'Monthly discount',
    'monthly_discount_help' => 'For a stay of 28 days or more, in percent.',
    // Règle d'annulation d'une offre (décision 2026-12-11-regle-d-annulation-par-offre).
    'cancellation' => 'Cancellation policy',
    'cancellation_help' => 'Empty: the app\'s rule, shown in “Book”.',
    'cancellations' => [
        'flexible' => 'Flexible: up to 24 hours before',
        'moderate' => 'Moderate: up to 5 days before',
        'strict' => 'Strict: up to 14 days before',
    ],
    'days_count' => '{1} 1 day|[2,*] :count days',
    'min_days' => 'Minimum stay',
    'min_days_help' => 'Leave empty for 1 day.',
    'notice_days' => 'Advance notice',
    'notice_days_help' => 'How many days before arrival a booking must come in. Leave empty for none.',
    'deposit' => 'Deposit',
    'price' => 'Rent',
    // Étapes du formulaire de l'app (décision 2026-11-19-contrat-formulaire-etapes-symbole-devise).
    'steps' => [
        'sale_price' => 'Price',
        'rules' => 'Rules',
        'informations' => 'Information',
        'photos' => 'Photos',
        'presentation' => 'Presentation',
        'price' => 'Price and availability',
        'place' => 'Location',
        'features' => 'Features',
    ],
    // Filtres de la vitrine (décision 2026-11-19-contrat-filtres-vitrine).
    'filters' => [
        'amenities_help' => 'Offers that have all the chosen amenities.',
        'rules_help' => 'Offers that have all the chosen rules.',
        'any' => 'All',
        'furnished' => 'Yes',
        'unfurnished' => 'No',
        'bedrooms' => 'Bedrooms',
        'bathrooms' => 'Bathrooms',
        'available_from' => 'Free on',
        'available_from_help' => 'Offers available on this date or earlier.',
    ],
    // Équipements (décision 2026-11-19-contrat-multiselect-intervalle-equipements).
    'amenities_label' => 'Amenities',
    'amenities' => [
        'wifi' => 'Wi-Fi',
        'parking' => 'Parking',
        'free_parking' => 'Free parking',
        'air_conditioning' => 'Air conditioning',
        'hot_water' => 'Hot water',
        'generator' => 'Generator',
        'water_tank' => 'Water tank / borehole',
        'security' => 'Guard / security',
        'equipped_kitchen' => 'Equipped kitchen',
        'washing_machine' => 'Washing machine',
        'iron' => 'Iron',
        'tv' => 'Television',
        'balcony' => 'Balcony / terrace',
        'pool' => 'Swimming pool',
        'cameras' => 'Security cameras',
    ],
    // Règles et informations pratiques (décision 2026-11-19-contrat-regles-informations).
    // Les instructions d'arrivée, privées (décision 2026-12-10-instructions-d-arrivee).
    'arrival_instructions' => 'Arrival instructions',
    'arrival_instructions_help' => 'Access, keys, door code, who to contact… Shown to the guest only, once their booking is accepted.',
    'rules' => [
        // Les heures d'un meublé (décision 2026-11-20-heures-arrivee-depart).
        'check_in_from' => 'Check-in from',
        'check_out_until' => 'Check-out no later than',
        'documents' => 'Required documents',
        'document_options' => [
            'id_card' => 'ID card',
            'passport' => 'Passport',
            'residence_permit' => 'Residence permit',
            'proof_of_income' => 'Proof of income',
            'guarantor' => 'Guarantor',
            'deposit' => 'Security deposit',
        ],
        'pets' => 'Pets allowed',
        'smoking' => 'Smoking allowed',
        'parties' => 'Parties and events allowed',
        'yes' => 'Yes',
        'no' => 'No',
    ],
];
