<?php

// Domaine « location de logements » (décision 2026-11-18-annonces-et-domaines).

return [
    'singular' => 'Annonce',
    'plural' => 'Annonces',
    'mine' => 'Mes annonces',
    'add' => 'Ajouter une annonce',
    'request' => 'Réservation',
    // Sous le type d'annonce d'une annonce déjà publiée (décision 2026-12-06-vente-type-annonce).
    'fixed_once_published' => 'Une vente publiée reste une vente.',
    'rent_once_published' => 'Une location publiée ne devient pas une vente.',
    'sale_price' => 'Prix de vente',
    'negotiable' => 'Négociable',
    'land_title' => 'Titre foncier',
    'yes' => 'Oui',
    'no' => 'Non',
    'property_type' => 'Bien',
    // Transaction, ex-type de location (décisions 2026-11-20-contrat-type-de-location, 2026-12-06-vente-type-annonce et 2026-12-06-libelle-transaction).
    'rental_type' => 'Transaction',
    'rental_types' => [
        'long_term' => 'Location',
        'furnished' => 'Location meublée',
        'shared' => 'Colocation',
        'sale' => 'Vente',
    ],
    'property_types' => [
        'apartment' => 'Appartement',
        'house' => 'Maison',
        'studio' => 'Studio',
        'room' => 'Chambre',
        'land' => 'Terrain',
    ],
    // Titre dans les listes : « meublé » accordé au type, entre le type et la ville.
    'furnished_words' => [
        'apartment' => 'meublé',
        'house' => 'meublée',
        'studio' => 'meublé',
        'room' => 'meublée',
        'land' => '',
    ],
    // Unité du loyer : par jour pour un meublé, par mois sinon.
    'price_units' => [
        'day' => 'jour',
        'month' => 'mois',
    ],
    // Sous-titre des listes : le nombre de chambres, s'il y en a plus d'une.
    'furnished' => 'Meublé',
    'surface' => 'Surface',
    'rooms' => 'Pièces',
    'rooms_help' => 'Les demi-pièces sont admises (3,5).',
    'bedrooms' => 'Chambres',
    'max_guests' => 'Voyageurs maximum',
    'max_guests_help' => 'Enfants compris.',
    'bathrooms' => 'Salles de bain',
    'kitchens' => 'Cuisines',
    'cameras' => 'Caméras de surveillance',
    'free_parking' => 'Parking gratuit',
    'borehole' => 'Forage',
    'generator' => 'Groupe électrogène',
    // Les deux catégories racines des cases (décision 2026-11-25-cases-par-categories).
    'flag_roots' => ['rules' => 'Règles', 'features' => 'Équipements'],
    'available_from' => 'Disponible dès le',
    // La date arrivée (décision 2027-01-02-saisie-d-une-annonce).
    'available' => 'Disponible',
    'available_now' => 'Maintenant',
    'charges' => 'Charges mensuelles',
    'charges_help' => 'En plus du loyer.',
    'deposit_months' => 'Caution',
    'advance_months' => 'Avance de loyer',
    'months' => 'mois',
    // Durée minimum d'un séjour meublé (décision 2026-12-11-duree-minimum-et-prevenance).
    'days' => 'jours',
    // Réductions à la semaine et au mois (décision 2026-12-11-reductions-semaine-mois).
    'weekly_discount' => 'Réduction à la semaine',
    'weekly_discount_help' => 'Pour un séjour de 7 jours ou plus, en pour cent.',
    'monthly_discount' => 'Réduction au mois',
    'monthly_discount_help' => 'Pour un séjour de 28 jours ou plus, en pour cent.',
    'monthly_discount_too_low' => 'La réduction au mois doit être d\'au moins :percent %, celle à la semaine. Laissez vide pour appliquer la même.',
    'days_count' => '{1} 1 jour|[2,*] :count jours',
    'min_days' => 'Durée minimum d\'un séjour',
    'min_days_help' => 'Laissez vide pour 1 jour.',
    // La règle d'annulation d'un séjour (décision 2026-12-25-regle-d-annulation-en-jours).
    'cancel_days' => 'Annulation',
    'cancel_days_help' => 'Combien de jours avant l\'arrivée le client peut encore annuler.',
    'cancel_days_value' => '{1} Jusqu\'à 1 jour avant l\'arrivée|[2,*] Jusqu\'à :count jours avant l\'arrivée',
    'deposit' => 'Caution',
    'price' => 'Loyer',
    // Étapes du formulaire de l'app (décision 2026-11-19-contrat-formulaire-etapes-symbole-devise).
    'steps' => [
        'sale_price' => 'Prix',
        'rules' => 'Règles',
        'informations' => 'Informations',
        'photos' => 'Photos',
        'presentation' => 'Présentation',
        'price' => 'Prix et disponibilité',
        'place' => 'Localisation',
        'features' => 'Caractéristiques',
    ],
    // Filtres de la vitrine (décision 2026-11-19-contrat-filtres-vitrine).
    'filters' => [
        'amenities_help' => 'Les annonces qui ont tous les équipements choisis.',
        'rules_help' => 'Les annonces qui ont toutes les règles choisies.',
        'any' => 'Tous',
        'furnished' => 'Oui',
        'unfurnished' => 'Non',
        'bedrooms' => 'Chambres',
        'bathrooms' => 'Salles de bain',
        'available_from' => 'Libre le',
        'available_from_help' => 'Les annonces disponibles à cette date ou avant.',
        'check_in' => 'Arrivée',
        'check_out' => 'Départ',
        'check_out_help' => 'Les annonces libres à ces dates.',
    ],
    // Équipements (décision 2026-11-19-contrat-multiselect-intervalle-equipements).
    'amenities_label' => 'Équipements',
    'amenities' => [
        'wifi' => 'Wifi',
        'parking' => 'Parking',
        'free_parking' => 'Parking gratuit',
        'air_conditioning' => 'Climatisation',
        'hot_water' => 'Eau chaude',
        'generator' => 'Groupe électrogène',
        'water_tank' => "Réserve d'eau / forage",
        'security' => 'Gardien / sécurité',
        'equipped_kitchen' => 'Cuisine équipée',
        'washing_machine' => 'Lave-linge',
        'iron' => 'Fer à repasser',
        'tv' => 'Télévision',
        'balcony' => 'Balcon / terrasse',
        'pool' => 'Piscine',
        'cameras' => 'Caméras de surveillance',
    ],
    // Règles et informations pratiques (décision 2026-11-19-contrat-regles-informations).
    // Les instructions d'arrivée, privées (décision 2026-12-10-instructions-d-arrivee).
    'arrival_instructions' => 'Instructions d\'arrivée',
    'arrival_instructions_help' => 'Accès, clés, digicode, personne à contacter… Montrées au client seulement, une fois sa réservation acceptée.',
    'rules' => [
        // Les heures d'un meublé (décision 2026-11-20-heures-arrivee-depart).
        'check_in_from' => 'Arrivée à partir de',
        'check_out_until' => 'Départ au plus tard',
        'documents' => 'Documents demandés',
        'document_options' => [
            'id_card' => "Pièce d'identité",
            'passport' => 'Passeport',
            'residence_permit' => 'Titre de séjour',
            'proof_of_income' => 'Justificatif de revenus',
            'guarantor' => 'Garant',
            'deposit' => 'Dépôt de garantie',
        ],
        'pets' => 'Animaux acceptés',
        'smoking' => 'Fumeurs acceptés',
        'parties' => 'Fêtes et événements autorisés',
        'yes' => 'Oui',
        'no' => 'Non',
    ],
];
