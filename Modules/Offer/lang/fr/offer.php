<?php

// Annonces, communes à tous les domaines (décision 2026-11-18-annonces-et-domaines).

return [
    // Montrer les dates occupées (décision 2026-11-29-consentements).
    'show_taken_dates' => 'Montrer les dates occupées',
    'show_taken_dates_help' => 'Sur le calendrier des réservations. Désactivé, les dates prises ne sont pas grisées, et une réservation sur ces dates est refusée.',
    // Quand l'adresse est montrée (décision 2026-11-29-consentements).
    'address_visibility' => "Quand montrer l'adresse",
    'address_visibility_help' => 'Les autres membres voient toujours la ville.',
    'address_visibilities' => [
        'always' => 'Toujours, sur la fiche de l\'annonce',
        'accepted' => 'Après une réservation acceptée',
        'never' => 'Jamais',
    ],
    // Pas encore identifié : le bouton de « Mes logements » ouvre l'identification (décision 2026-11-29-annonces-des-membres-identifies).
    'identify_to_add' => 'Identifiez-vous pour ajouter',
    // L'entrée du menu ⋮ de « Mes annonces » (décision 2026-12-02-mes-annonces-ajouter-en-menu).
    'add_in_menu' => 'Ajouter',
    // La barre du bas de « Mes annonces » (décision 2026-12-02-barre-mes-annonces).
    'section' => ['notifications' => 'Notifications'],
    'singular' => 'annonce',
    'plural' => 'annonces',
    'title' => 'Annonces',
    'navigation_group' => 'Annonces',
    'owner' => 'Annonceur',
    'title_field' => 'Titre',
    'description' => 'Description',
    'category' => 'Catégorie',
    'country' => 'Pays',
    'price_currency_help' => "Dans la devise du pays de l'annonce.",
    'price' => 'Prix',
    'currency' => 'Devise',
    'address' => 'Adresse',
    'address_country' => "L'adresse doit être dans le pays de l'annonce.",
    'address_help' => 'Choisie parmi les adresses de votre compte.',
    'status' => 'Statut',
    // Une demande en cours verrouille le statut et le retrait (décision 2026-11-22-logement-verrouille-par-demandes).
    'accepted_locked' => 'Cette annonce a une réservation acceptée : elle ne peut être ni supprimée ni archivée avant la fin du séjour ou de la visite. Pas encore commencée, la réservation peut d\'abord être annulée depuis sa page.',
    // Retirer une annonce (contrat 2026-12-23-supprimer-ou-archiver-une-annonce).
    // L'effacement d'une annonce supprimée (même contrat).
    'purge' => [
        'done' => '{0} Aucune annonce effacée.|{1} 1 annonce effacée.|[2,*] :count annonces effacées.',
        'notice' => 'Supprimée le :deleted. Effacée pour de bon à partir du :date, sans retour possible.',
    ],
    'pending_refused' => '{1} 1 réservation en attente sera refusée, et le client prévenu.|[2,*] :count réservations en attente seront refusées, et les clients prévenus.',
    // Les confirmations du back-office (contrat 2026-12-24-annonce-supprimee-ou-restauree-par-l-equipe).
    'team' => [
        'delete_many_title' => 'Supprimer les annonces sélectionnées',
        'restore_many_title' => 'Restaurer les annonces sélectionnées',
        'owner_told' => "L'annonceur sera prévenu.",
        'owners_told' => 'Les annonceurs seront prévenus.',
        'promotions_lost' => '{1} 1 annonce perdra sa mise en avant.|[2,*] :count annonces perdront leur mise en avant.',
        'restored_draft' => 'Elle reviendra en brouillon, sans sa mise en avant.',
        'restored_status' => 'Elle reviendra avec le statut « :status », sans sa mise en avant.',
        'restored_many' => 'Les annonces publiées reviendront en brouillon, les autres garderont leur statut ; aucune ne retrouvera sa mise en avant.',
    ],
    'status_refuses' => 'En brouillon ou archivée : :notice',
    'published_at' => 'Publiée le',
    'photos' => 'Photos',
    'photos_help' => 'La première est la photo principale. JPEG, PNG ou WebP, au moins :pixels px de large.',
    'attributes' => 'Caractéristiques',
    'deactivated_help' => "L'équipe Stay a désactivé cette annonce : seule l'équipe peut la remettre en ligne. Le détail est dans Messages.",
    // Sous « Statut », selon ce qu'elle a en cours (décision 2026-12-22-statut-sans-effet-sur-les-packs).
    'status_keeps' => [
        'pack' => "En brouillon ou archivée, l'annonce garde sa place dans son pack, dont la durée continue de courir. Pour libérer la place, retirez-la du pack.",
        'promotion' => "En brouillon ou archivée, l'annonce garde sa mise en avant, dont la durée continue de courir.",
        'both' => "En brouillon ou archivée, l'annonce garde sa place dans son pack et sa mise en avant, dont la durée continue de courir. Pour libérer la place, retirez-la du pack.",
    ],
    // La consigne à qui publie (contrat 2026-12-22-suspension-et-reservations).
    'no_payment_before_arrival' => 'Ne demandez aucun paiement avant l\'arrivée.',
    'statuses' => [
        'draft' => 'Brouillon',
        'published' => 'Publiée',
        'archived' => 'Archivée',
        'deactivated' => "Désactivée par l'équipe",
    ],
    'one_per_account' => 'Votre compte a déjà une annonce.',
    'category_resource' => [
        'singular' => 'catégorie',
        'plural' => 'catégories',
        'name' => 'Nom',
        'slug' => 'Slug',
        'slug_help' => 'Tiré du nom à la création ; il ne change plus.',
        'position' => 'Position',
        'offers_count' => 'Annonces',
        'parent' => 'Catégorie parente',
        'parent_none' => 'Aucune (catégorie racine)',
        'children' => 'Sous-catégories',
        'cycle' => "Une catégorie ne peut pas être rangée sous elle-même ni sous l'une de ses sous-catégories.",
        'has_children' => "Cette catégorie a des sous-catégories : supprimez-les ou déplacez-les d'abord.",
    ],
    'form' => [
        'create_title' => 'Ajouter : :label',
        'edit_title' => 'Modifier : :label',
        'save' => 'Enregistrer',
        'saved' => 'Enregistré.',
    ],
    'browse' => [
        'empty' => "Aucune annonce publiée dans ce pays pour l'instant.",
    ],
    'list' => [
        // Le filtre de « Mes annonces » (contrat 2026-12-18-mise-en-avant-par-packs).
        'filter_promotion' => 'Mise en avant',
        // Sur la carte de « Mes annonces » et sous « Réservations » de sa page (décision 2026-12-12-en-attente-en-cours).
        'pending_short' => '{1} :count en attente|[2,*] :count en attente',
        'ongoing_short' => '{1} :count en cours|[2,*] :count en cours',
        // Le nombre de la liste, sous les filtres (décision 2026-11-22-listes-nombre-en-tete).
        'count' => '{0} Aucune annonce|{1} :count annonce|[2,*] :count annonces',
        // Au-delà de 1000, dans la recherche (décision 2026-11-25-recherche-plus-de-1000).
        'count_over' => 'Plus de :count annonces',
        // Le nombre des favoris (décision 2026-11-25-nombre-favoris).
        'favorites_count' => '{0} Aucun favori|{1} :count favori|[2,*] :count favoris',
        // Le nombre de vues, sur les cartes du propriétaire (décision 2026-11-25-compteurs-annonces).
        'views' => '{0} Aucune vue|{1} :count vue|[2,*] :count vues',
        // Décision 2026-12-02-mes-annonces-avis-favoris.
        'saves' => '{0} Aucun favori|{1} :count favori|[2,*] :count favoris',
        'empty' => 'Rien pour l\'instant.',
        'view' => 'Voir',
        'create' => 'Ajouter',
        'confirm' => 'Retirer cette annonce ?',
        'remove' => 'Retirer',
        'removed' => 'Annonce retirée.',
        // Publiée, hors de sa période d'affichage (décision 2026-12-03-mes-annonces-periode-affichage).
        'published_from' => 'À partir du :date',
        'not_shown' => 'Pas affichée',
        'expired_on' => 'Expirée le :date',
        // Publiée, sa fin dans la pastille (décision 2026-12-03-annonce-publiee-jusqu-au), raccourcie comme celle d'un partenaire
        // (décision 2026-12-17-annonce-expire-le).
        'published_until' => 'Expire le :date',
        'expires_today' => "Expire aujourd'hui",
        'expires_tomorrow' => 'Expire demain',
        'expires_in' => 'Expire dans :count jours',
        // Publier, dépublier (décision 2026-11-23-publier-depublier-menu).
        'publish' => 'Publier',
        'published' => 'Annonce publiée.',
        'unpublish' => 'Dépublier',
        'unpublished' => 'Annonce repassée en brouillon.',
        'unpublish_confirm' => 'Repasser cette annonce en brouillon ? :notice',
    ],
    // Vedette et favoris (décision 2026-11-19-contrat-vedette-favoris).
    'featured_until' => "En vedette jusqu'au",
    'featured' => 'En vedette',
    'views_count' => 'Vues',
    'clicks_count' => 'Clics',
    'featured_help' => 'Son pack « À la une » et sa fin : l\'annonce est dans le bloc « À la une » de l\'accueil et en tête de la recherche jusqu\'à ce jour inclus. L\'annonceur l\'achète comme un pack.',
    'boosted_until' => "En vedette dans la région jusqu'au",
    'boosted_help' => 'Son pack « En vedette dans la région » et sa fin : l\'annonce passe en tête du carrousel de sa région sur l\'accueil et de la recherche dans sa région, après les annonces « À la une », jusqu\'à ce jour inclus. L\'annonceur l\'achète comme un pack.',
    'favorites' => [
        'title' => 'Mes favoris',
        'empty' => "Aucun favori pour l'instant. Touchez le cœur d'une annonce pour la retrouver ici.",
        'own_offer' => 'Vous ne pouvez pas mettre votre propre annonce en favori.',
    ],
    // Listes de favoris (décision 2026-11-27-listes-de-favoris).
    'wishlists' => [
        'default_name' => 'Favoris',
        'recent' => 'Récemment consultés',
        'count' => '{0} Aucune annonce|{1} :count annonce|[2,*] :count annonces',
        'empty' => "Aucune annonce dans cette liste pour l'instant.",
        'choose' => 'Enregistrer dans une liste',
        'create' => 'Créer une liste',
        'create_submit' => 'Créer',
        'name' => 'Nom de la liste',
        'list' => 'Liste',
        'rename' => 'Renommer',
        'rename_title' => 'Renommer la liste',
        'save' => 'Enregistrer',
        'renamed' => 'Liste renommée.',
        'delete' => 'Supprimer',
        'delete_title' => 'Supprimer la liste',
        'delete_text' => 'La liste est supprimée ; les annonces restent en ligne et dans vos autres listes.',
        'deleted' => 'Liste supprimée.',
        'remove' => 'Retirer',
        'remove_confirm' => 'Retirer cette annonce de la liste ?',
        'removed' => 'Annonce retirée de la liste.',
        // « Enregistrer dans une liste » (décision 2026-12-01-panneau-favoris-servi).
        'none' => "Aucune liste pour l'instant.",
        'saved' => 'Enregistrée dans « :name ».',
        'created' => 'Enregistrée dans la nouvelle liste.',
        'too_many' => "Vous avez déjà :max listes : rangez l'annonce dans l'une d'elles.",
    ],
    // Section « Accès » du back-office (décision 2026-11-19-acces-avis-backoffice).
    'access' => 'Accès',
    // Décision 2026-11-23-annonce-paye-a-partir-du.
    'starts_at' => 'Payé à partir du',
    'starts_help' => "Si le paiement est appliqué (page Application), l'annonce n'est visible des autres qu'à partir de cette date ; vide : dès maintenant.",
    // Les dates d'une annonce, celles de son pack (décision 2026-12-17-periode-lue-sur-le-pack).
    'pack_period_help' => 'Celles de son pack : elles changent avec lui (achat, prolongation).',
    'expires_at' => "Payé jusqu'au",
    'expires_help' => "Si le paiement est appliqué (page Application), l'annonce n'est plus visible des autres après cette date ; vide : pas visible.",
    'reviews' => 'Avis',
    // Onglets de l'annonce dans le back-office (décision 2026-11-19-ombre-coeur-onglets-annonce).
    'tabs' => [
        'stats' => 'Statistiques',
        'listing' => 'Général',
        'price' => 'Prix',
        'rules' => 'Règles',
        'informations' => 'Informations',
        'location' => 'Localisation',
    ],
    // Filtres de la vitrine (décision 2026-11-19-contrat-filtres-vitrine).
    'filters' => [
        'city' => 'Ville',
        'price' => 'Prix',
        'identified' => 'Membre identifié',
        'any' => 'Tous',
        'yes' => 'Oui',
        'no' => 'Non',
    ],
    // Adresse saisie (décision 2026-11-19-contrat-adresse-annonce-recherche).
    'street' => 'Rue',
    'street_help' => 'Tapez au moins 3 caractères : les adresses connues sont proposées.',
    'zip' => 'Code postal',
    'city' => 'Ville',
    // Indications sur l'adresse (décision 2026-11-19-description-adresse-annonce).
    'show_address' => 'Afficher l\'adresse',
    'show_address_help' => 'Sinon, la fiche de l\'annonce ne montre pas sa localisation.',
    // Le bien et la transaction, en lecture seule en édition (décision 2026-12-19-bien-et-transaction-fixes).
    'fixed_on_edit' => "Choisi à la création de l'annonce : il ne change plus.",
    'phone' => 'Téléphone de contact',
    'contact_help' => 'Montré au client depuis sa réservation, une fois acceptée ; vide, celui de votre compte.',
    'indication' => "Indications sur l'adresse",
    'indication_placeholder' => 'Ex. : derrière le marché, portail bleu',
    // Blocs d'informations (décision 2026-11-19-contrat-offer-informations).
    'informations' => [
        'label' => 'Informations',
        'add' => 'Ajouter une information',
        'panel_submit' => 'Valider',
        'remove' => 'Supprimer',
        'title' => 'Titre',
        'title_placeholder' => 'Ex. : Arrivée, Parking, Animaux',
        'description' => 'Description',
        'help' => "Des blocs d'informations pratiques, chacun avec un titre : arrivée, parking, règles de la maison…",
    ],
    // Langue de saisie (décision 2026-11-19-contrat-langue-saisie-allemand).
    'content_locale' => [
        'step' => 'Langue',
        'label' => 'Langue de saisie',
        'help' => "Dans quelle langue modifiez-vous cette annonce ? Une langue à traduire est pré-remplie avec le texte d'origine.",
        'original' => "langue d'origine",
        'translated' => 'traduite',
        'to_translate' => 'à traduire',
    ],
    // Titres des sections de la fiche, servis avec elles (décision 2026-11-19-sections-construites-laravel).
    // « Publiée par » sur la fiche (décision 2026-11-25-fiche-publiee-par).
    'publisher' => [
        'name' => 'Publié par',
        'since' => 'Membre depuis',
        'identified' => 'Identifié',
        'yes' => 'Oui',
        'no' => 'Non',
    ],
    // « 3 avis », avant la liste complète des avis (décision 2026-11-25-liste-avis-titre-nombre).
    'reviews_count' => '{1} :count avis|[2,*] :count avis',
    // Hors de sa période d'affichage, pour les autres (décision 2026-12-03-annonce-hors-periode-fiche).
    // Une annonce en tête par son abonnement de mise en avant (décision 2026-12-20-annonce-sponsorisee).
    'sponsored' => 'Sponsorisé',
    'unavailable' => [
        'text' => "Cette annonce n'est plus disponible pour le moment.",
        'tag' => 'Plus disponible',
    ],
    'section_titles' => [
        'availability' => 'Disponibilité',
        'publisher' => 'Annonceur',
        'description' => 'Description',
        'location' => 'Localisation',
        'facts' => 'Caractéristiques',
        'rules' => 'Règles',
        'reviews' => 'Avis',
    ],
    // Bouton de la barre fixe de sa propre annonce (décision 2026-11-19-fiche-bouton-modifier).
    'edit' => 'Modifier',
    // Groupes du menu du profil (décision 2026-11-19-contrat-reservations-logements-profil).
    'profile_groups' => [
        'traveler' => 'Espace client',
        'host' => 'Espace annonceur',
    ],
    // La page d'une annonce, ouverte par sa carte de « Mes annonces » (décision 2026-12-05-page-annonce).
    // Les événements du calendrier exporté d'une annonce (décision 2026-12-11-exporter-le-calendrier).
    'calendar_export' => [
        'stay' => 'Séjour réservé',
        'visit' => 'Visite',
        'blocked' => 'Indisponible',
    ],
    // La qualité de l'annonce (décision 2026-12-11-qualite-de-l-annonce).
    'quality' => [
        'title' => 'Annonce complète à :percent %',
        'photos' => '{1} Ajoutez encore 1 photo|[2,*] Ajoutez encore :count photos',
        'description' => 'Décrivez davantage le logement (:count caractères au moins)',
        'surface' => 'Indiquez la surface',
        'features' => 'Indiquez les équipements',
        'address' => 'Précisez l\'adresse',
    ],
    // Les statistiques d'une annonce (décision 2026-12-11-statistiques-annonce).
    'stats' => [
        // Les deux zones de mise en avant de l'accueil, sur 30 jours (décision 2026-12-20-statistiques-zones-mises-en-avant).
        // Ses vues dans le carrousel de sa région (décision 2026-12-20-vues-carrousel-region).
        'zone_region' => 'Carrousel de sa région sur 30 jours',
        'zone_featured' => 'Bloc « À la une » sur 30 jours',
        'zone_boosted' => 'En vedette dans la région sur 30 jours',
        // Apparitions : tiré dans le carrousel, vu ou non ; puis ses vues, en milieu de ligne (décision 2026-12-20-apparitions-et-vues).
        'drawn' => '{0} Aucune apparition|{1} :count apparition|[2,*] :count apparitions',
        'seen' => '{0} aucune vue|{1} :count vue|[2,*] :count vues',
        // « Vues » plutôt qu'« apparitions » (« faire pareil pour apparition en vues »).
        'appearances' => '{0} Aucune vue|{1} :count vue|[2,*] :count vues',
        // « Clics » plutôt qu'« ouvertures » (« renommer ouvertures en clics »).
        'openings' => '{0} aucun clic|{1} :count clic|[2,*] :count clics',
        'recent' => ':total au total · :month sur 30 jours',
        'conversion' => 'Réservations sur 30 jours',
        'bookings' => '{0} Aucune|{1} 1 réservation|[2,*] :count réservations',
        'rate' => ':percent % des ouvertures de la fiche',
        'occupancy' => 'Occupation en :month',
        'occupancy_value' => ':percent % (:taken jours sur :days)',
        'revenue' => 'Revenus de :month',
        'no_revenue' => 'Aucun séjour accepté',
    ],
    'space' => [
        'next_booking' => 'Prochaine : :date',
        // Dupliquer une annonce (décision 2026-12-11-dupliquer-une-annonce).
        'duplicate' => 'Dupliquer',
        'duplicated' => 'Annonce dupliquée : la copie est en brouillon dans « Mes annonces ».',
        'copy_suffix' => '(copie)',
        // Partager une annonce (décision 2026-12-11-partager-une-annonce).
        'share' => 'Partager sur WhatsApp',
        'share_text' => '« :title » sur :app : :link',
        // Exporter le calendrier (décision 2026-12-11-exporter-le-calendrier).
        'calendar_export' => 'Exporter le calendrier',
        // Les conséquences de la suppression (« supprimer l'annonce formulaire mettre une description qui explique les conséquences »).
        'remove_text' => 'Elle n\'apparaîtra plus dans « Mes annonces », les recherches ni les favoris : personne ne pourra plus la voir ni la réserver. Si elle est dans un pack, sa place se libère. Vous ne pourrez pas la récupérer.',
        'remove_archive' => 'Pour la retirer seulement un temps, archivez-la plutôt.',
        'remove_promotion' => 'Sa mise en avant, payée jusqu\'au :date, sera perdue.',
        'remove_promotion_paused' => 'Sa mise en avant, en pause pendant la suspension du compte, sera perdue.',
        'remove_title' => 'Supprimer l\'annonce',
        'remove' => 'Supprimer',
        'remove_confirm' => 'Supprimer cette annonce ?',
        'removed' => 'Annonce supprimée.',
        'photos_count' => '{0} Aucune photo|{1} :count photo|[2,*] :count photos',
        'information' => 'Informations',
        'information_description' => 'Photos, description, prix et adresse',
        'statistics' => 'Statistiques',
        'views' => 'Vues',
        'clicks' => 'Clics',
        'saves' => 'Favoris',
        'rating' => 'Note',
        'reviews' => '{0} aucun avis|{1} :count avis|[2,*] :count avis',
        'no_reviews' => 'Aucun avis',
        'public' => 'Voir',
        'extend' => "Prolonger l'abonnement",
        'choose' => 'Choisir un abonnement',
        'bookings' => 'Réservations',
        'messages' => 'Messages',
        // Ses notifications d'avis (décision 2026-12-07-invitations-avis-sejour).
        'reviews_link' => 'Avis',
        'messages_count' => '{0} Aucun message|{1} :count message|[2,*] :count messages',
    ],
    // La ligne en tête de « Info » d'une notification qui concerne une annonce (décision 2026-12-06-info-lien-annonce-partout).
    'info_line' => 'Annonce',
    // « Annonce » dans le filtre « Concerne » des notifications (décision 2026-12-06-filtre-annonce-ou-partenaire).
    'notify_subject' => 'Annonce',
];
