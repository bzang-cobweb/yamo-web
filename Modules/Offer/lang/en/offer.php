<?php

// Offers, common to every domain (decision 2026-11-18-offres-et-domaines).

return [
    // Montrer les dates occupées (décision 2026-11-29-consentements).
    'show_taken_dates' => 'Show booked dates',
    'show_taken_dates_help' => 'On the booking calendar. Turned off, booked dates are not greyed out, and a booking for those dates is declined.',
    // Quand l'adresse est montrée (décision 2026-11-29-consentements).
    'address_visibility' => 'When to show the address',
    'address_visibility_help' => 'Other members always see the city.',
    'address_visibilities' => [
        'always' => 'Always, on the offer page',
        'accepted' => 'After an accepted booking',
        'never' => 'Never',
    ],
    // Pas encore identifié : le bouton de « Mes logements » ouvre l'identification (décision 2026-11-29-offres-des-membres-identifies).
    'identify_to_add' => 'Verify your identity to add',
    // L'entrée du menu ⋮ de « Mes offres » (décision 2026-12-02-mes-offres-ajouter-en-menu).
    'add_in_menu' => 'Add',
    // La barre du bas de « Mes offres » (décision 2026-12-02-barre-mes-offres).
    'section' => ['notifications' => 'Notifications'],
    'singular' => 'offer',
    'plural' => 'offers',
    'title' => 'Offers',
    'navigation_group' => 'Offers',
    'owner' => 'Advertiser',
    'title_field' => 'Title',
    'description' => 'Description',
    'category' => 'Category',
    'country' => 'Country',
    'price_currency_help' => "In the currency of the offer's country.",
    'price' => 'Price',
    'currency' => 'Currency',
    'address' => 'Address',
    'address_country' => "The address must be in the offer's country.",
    'address_help' => 'Chosen among your account addresses.',
    'status' => 'Status',
    // Une demande en cours verrouille le statut et le retrait (décision 2026-11-22-logement-verrouille-par-demandes).
    'accepted_locked' => 'This listing has an accepted booking: it cannot be deleted or archived until the stay or visit is over. If it has not started yet, the booking can first be cancelled from its page.',
    // Retirer une annonce (contrat 2026-12-23-supprimer-ou-archiver-une-annonce).
    // L'effacement d'une annonce supprimée (même contrat).
    'purge' => [
        'done' => '{0} No listing erased.|{1} 1 listing erased.|[2,*] :count listings erased.',
        'notice' => 'Deleted on :deleted. Erased for good from :date, with no way back.',
    ],
    'pending_refused' => '{1} 1 pending booking will be declined, and the guest informed.|[2,*] :count pending bookings will be declined, and the guests informed.',
    // Les confirmations du back-office (contrat 2026-12-24-annonce-supprimee-ou-restauree-par-l-equipe).
    'team' => [
        'delete_many_title' => 'Delete the selected listings',
        'restore_many_title' => 'Restore the selected listings',
        'owner_told' => 'The owner will be informed.',
        'owners_told' => 'The owners will be informed.',
        'promotions_lost' => '{1} 1 listing will lose its promotion.|[2,*] :count listings will lose their promotion.',
        'restored_draft' => 'It will come back as a draft, without its promotion.',
        'restored_status' => 'It will come back with the status “:status”, without its promotion.',
        'restored_many' => 'Published listings will come back as drafts, the others will keep their status; none will get its promotion back.',
    ],
    'status_refuses' => 'As a draft or archived: :notice',
    'published_at' => 'Published on',
    'photos' => 'Photos',
    'photos_help' => 'The first one is the main photo. JPEG, PNG or WebP, at least :pixels px wide.',
    'attributes' => 'Features',
    'deactivated_help' => 'The Stay team deactivated this listing: only the team can put it back online. The details are in Messages.',
    // Sous « Statut », selon ce qu'elle a en cours (décision 2026-12-22-statut-sans-effet-sur-les-packs).
    'status_keeps' => [
        'pack' => 'As a draft or archived, the listing keeps its place in its pack, whose period keeps running. To free the place, remove it from the pack.',
        'promotion' => 'As a draft or archived, the listing keeps its promotion, whose period keeps running.',
        'both' => 'As a draft or archived, the listing keeps its place in its pack and its promotion, whose periods keep running. To free the place, remove it from the pack.',
    ],
    // La consigne à qui publie (contrat 2026-12-22-suspension-et-reservations).
    'no_payment_before_arrival' => 'Do not ask for any payment before arrival.',
    'statuses' => [
        'draft' => 'Draft',
        'published' => 'Published',
        'archived' => 'Archived',
        'deactivated' => 'Deactivated by the team',
    ],
    'one_per_account' => 'Your account already has an offer.',
    'category_resource' => [
        'singular' => 'category',
        'plural' => 'categories',
        'name' => 'Name',
        'slug' => 'Slug',
        'slug_help' => 'Made from the name when created; it no longer changes.',
        'position' => 'Position',
        'offers_count' => 'Offers',
        'parent' => 'Parent category',
        'parent_none' => 'None (root category)',
        'children' => 'Subcategories',
        'cycle' => 'A category cannot be placed under itself or one of its subcategories.',
        'has_children' => 'This category has subcategories: delete or move them first.',
    ],
    'form' => [
        'create_title' => 'Add: :label',
        'edit_title' => 'Edit: :label',
        'save' => 'Save',
        'saved' => 'Saved.',
    ],
    'browse' => [
        'empty' => 'No offers published in this country yet.',
    ],
    'list' => [
        // Le filtre de « Mes annonces » (contrat 2026-12-18-mise-en-avant-par-packs).
        'filter_promotion' => 'Promotion',
        // Sur la carte de « Mes offres » et sous « Réservations » de sa page (décision 2026-12-12-en-attente-en-cours).
        'pending_short' => '{1} :count pending|[2,*] :count pending',
        'ongoing_short' => '{1} :count ongoing|[2,*] :count ongoing',
        // Le nombre de la liste, sous les filtres (décision 2026-11-22-listes-nombre-en-tete).
        'count' => '{0} No offers|{1} :count offer|[2,*] :count offers',
        // Au-delà de 1000, dans la recherche (décision 2026-11-25-recherche-plus-de-1000).
        'count_over' => 'More than :count offers',
        // Le nombre des favoris (décision 2026-11-25-nombre-favoris).
        'favorites_count' => '{0} No favourites|{1} :count favourite|[2,*] :count favourites',
        // Le nombre de vues, sur les cartes du propriétaire (décision 2026-11-25-compteurs-offres).
        'views' => '{0} No views|{1} :count view|[2,*] :count views',
        // Décision 2026-12-02-mes-offres-avis-favoris.
        'saves' => '{0} No saves|{1} :count save|[2,*] :count saves',
        'empty' => 'Nothing yet.',
        'view' => 'View',
        'create' => 'Add',
        'confirm' => 'Remove this offer?',
        'remove' => 'Remove',
        'removed' => 'Offer removed.',
        // Publiée, hors de sa période d'affichage (décision 2026-12-03-mes-offres-periode-affichage).
        'published_from' => 'From :date',
        'not_shown' => 'Not displayed',
        'expired_on' => 'Expired on :date',
        // Publiée, sa fin dans la pastille (décision 2026-12-03-offre-publiee-jusqu-au), raccourcie comme celle d'un partenaire
        // (décision 2026-12-17-offre-expire-le).
        'published_until' => 'Expires on :date',
        'expires_today' => 'Expires today',
        'expires_tomorrow' => 'Expires tomorrow',
        'expires_in' => 'Expires in :count days',
        // Publier, dépublier (décision 2026-11-23-publier-depublier-menu).
        'publish' => 'Publish',
        'published' => 'Offer published.',
        'unpublish' => 'Unpublish',
        'unpublished' => 'Offer moved back to draft.',
        'unpublish_confirm' => 'Move this listing back to draft? :notice',
    ],
    // Vedette et favoris (décision 2026-11-19-contrat-vedette-favoris).
    'featured_until' => 'Featured until',
    'featured' => 'Featured',
    'views_count' => 'Views',
    'clicks_count' => 'Clicks',
    'featured_help' => 'Its “Featured” pack and its end: the listing is in the “Featured” block of the home page and at the top of the search until that day included. The advertiser buys it as a pack.',
    'boosted_until' => 'Featured in the region until',
    'boosted_help' => 'Its “Featured in the region” pack and its end: the listing comes first in its region\'s carousel on the home page and in search results in its region, after the “Featured” listings, until that day included. The advertiser buys it as a pack.',
    'favorites' => [
        'title' => 'My favorites',
        'empty' => 'No favorites yet. Tap the heart of an offer to find it here.',
        'own_offer' => 'You cannot add your own offer to your favorites.',
    ],
    // Wishlists (décision 2026-11-27-listes-de-favoris).
    'wishlists' => [
        'default_name' => 'Favorites',
        'recent' => 'Recently viewed',
        'count' => '{0} No offers|{1} :count offer|[2,*] :count offers',
        'empty' => 'No offers in this list yet.',
        'choose' => 'Save to a list',
        'create' => 'Create a list',
        'create_submit' => 'Create',
        'name' => 'List name',
        'list' => 'List',
        'rename' => 'Rename',
        'rename_title' => 'Rename the list',
        'save' => 'Save',
        'renamed' => 'List renamed.',
        'delete' => 'Delete',
        'delete_title' => 'Delete list',
        'delete_text' => 'The list is deleted; the offers stay online and in your other lists.',
        'deleted' => 'List deleted.',
        'remove' => 'Remove',
        'remove_confirm' => 'Remove this offer from the list?',
        'removed' => 'Offer removed from the list.',
        // « Enregistrer dans une liste » (décision 2026-12-01-panneau-favoris-servi).
        'none' => 'No lists yet.',
        'saved' => 'Saved to “:name”.',
        'created' => 'Saved to the new list.',
        'too_many' => 'You already have :max lists: save the offer to one of them.',
    ],
    // Section « Accès » du back-office (décision 2026-11-19-acces-avis-backoffice).
    'access' => 'Access',
    // Décision 2026-11-23-offre-paye-a-partir-du.
    'starts_at' => 'Paid from',
    'starts_help' => 'If payment is applied (Application page), the offer is visible to others only from this date; empty: right away.',
    // Les dates d'une offre, celles de son pack (décision 2026-12-17-periode-lue-sur-le-pack).
    'pack_period_help' => 'Those of its pack: they change with it (purchase, renewal).',
    'expires_at' => 'Paid until',
    'expires_help' => 'If payment is applied (Application page), the offer is no longer visible to others after this date; empty: not visible.',
    'reviews' => 'Reviews',
    // Onglets de l'offre dans le back-office (décision 2026-11-19-ombre-coeur-onglets-offre).
    'tabs' => [
        'stats' => 'Statistics',
        'listing' => 'General',
        'price' => 'Price',
        'rules' => 'Rules',
        'informations' => 'Information',
        'location' => 'Location',
    ],
    // Filtres de la vitrine (décision 2026-11-19-contrat-filtres-vitrine).
    'filters' => [
        'city' => 'City',
        'price' => 'Price',
        'identified' => 'Verified member',
        'any' => 'All',
        'yes' => 'Yes',
        'no' => 'No',
    ],
    // Adresse saisie (décision 2026-11-19-contrat-adresse-offre-recherche).
    'street' => 'Street',
    'street_help' => 'Type at least 3 characters: known addresses are suggested.',
    'zip' => 'Postal code',
    'city' => 'City',
    // Indications sur l'adresse (décision 2026-11-19-description-adresse-offre).
    'show_address' => 'Show the address',
    'show_address_help' => 'Otherwise, the offer page does not show its location.',
    // Le bien et la transaction, en lecture seule en édition (décision 2026-12-19-bien-et-transaction-fixes).
    'fixed_on_edit' => 'Chosen when the listing was created: it no longer changes.',
    'phone' => 'Contact phone',
    'contact_help' => 'Shown to the guest from their booking once accepted; if empty, the one of your account.',
    'indication' => 'Directions to the address',
    'indication_placeholder' => 'E.g. behind the market, blue gate',
    // Blocs d'informations (décision 2026-11-19-contrat-offer-informations).
    'informations' => [
        'label' => 'Information',
        'add' => 'Add information',
        'panel_submit' => 'Done',
        'remove' => 'Delete',
        'title' => 'Title',
        'title_placeholder' => 'E.g. Arrival, Parking, Pets',
        'description' => 'Description',
        'help' => 'Practical information blocks, each with a title: arrival, parking, house rules…',
    ],
    // Langue de saisie (décision 2026-11-19-contrat-langue-saisie-allemand).
    'content_locale' => [
        'step' => 'Language',
        'label' => 'Writing language',
        'help' => 'Which language are you editing this listing in? A language to translate is prefilled with the original text.',
        'original' => 'original language',
        'translated' => 'translated',
        'to_translate' => 'to translate',
    ],
    // Titres des sections de la fiche, servis avec elles (décision 2026-11-19-sections-construites-laravel).
    // « Publiée par » sur la fiche (décision 2026-11-25-fiche-publiee-par).
    'publisher' => [
        'name' => 'Published by',
        'since' => 'Member since',
        'identified' => 'Verified',
        'yes' => 'Yes',
        'no' => 'No',
    ],
    // « 3 avis », avant la liste complète des avis (décision 2026-11-25-liste-avis-titre-nombre).
    'reviews_count' => '{1} :count review|[2,*] :count reviews',
    // Hors de sa période d'affichage, pour les autres (décision 2026-12-03-offre-hors-periode-fiche).
    // Une annonce en tête par son abonnement de mise en avant (décision 2026-12-20-annonce-sponsorisee).
    'sponsored' => 'Sponsored',
    'unavailable' => [
        'text' => 'This offer is not available at the moment.',
        'tag' => 'Not available',
    ],
    'section_titles' => [
        'availability' => 'Availability',
        'publisher' => 'Advertiser',
        'description' => 'Description',
        'location' => 'Location',
        'facts' => 'Features',
        'rules' => 'Rules',
        'reviews' => 'Reviews',
    ],
    // Bouton de la barre fixe de sa propre offre (décision 2026-11-19-fiche-bouton-modifier).
    'edit' => 'Edit',
    // Groupes du menu du profil (décision 2026-11-19-contrat-reservations-logements-profil).
    'profile_groups' => [
        'traveler' => 'Customer area',
        'host' => 'Advertiser area',
    ],
    // An offer's page, opened from its « My offers » card (decision 2026-12-05-page-offre).
    // Les événements du calendrier exporté d'une offre (décision 2026-12-11-exporter-le-calendrier).
    'calendar_export' => [
        'stay' => 'Stay booked',
        'visit' => 'Visit',
        'blocked' => 'Unavailable',
    ],
    // La qualité de l'annonce (décision 2026-12-11-qualite-de-l-annonce).
    'quality' => [
        'title' => 'Listing :percent% complete',
        'photos' => '{1} Add 1 more photo|[2,*] Add :count more photos',
        'description' => 'Describe the place in more detail (at least :count characters)',
        'surface' => 'Give the surface area',
        'features' => 'List the amenities',
        'address' => 'Give the address',
    ],
    // Les statistiques d'une offre (décision 2026-12-11-statistiques-offre).
    'stats' => [
        // Les deux zones de mise en avant de l'accueil, sur 30 jours (décision 2026-12-20-statistiques-zones-mises-en-avant).
        // Ses vues dans le carrousel de sa région (décision 2026-12-20-vues-carrousel-region).
        'zone_region' => 'Region carousel over 30 days',
        'zone_featured' => '“Featured” block over 30 days',
        'zone_boosted' => 'Featured in the region over 30 days',
        // Apparitions : tiré dans le carrousel, vu ou non ; puis ses vues, en milieu de ligne (décision 2026-12-20-apparitions-et-vues).
        'drawn' => '{0} No appearances|{1} :count appearance|[2,*] :count appearances',
        'seen' => '{0} no views|{1} :count view|[2,*] :count views',
        // « Vues » plutôt qu'« apparitions » (« faire pareil pour apparition en vues »).
        'appearances' => '{0} No view|{1} :count view|[2,*] :count views',
        // « Clics » plutôt qu'« ouvertures » (« renommer ouvertures en clics »).
        'openings' => '{0} no click|{1} :count click|[2,*] :count clicks',
        'recent' => ':total in all · :month over 30 days',
        'conversion' => 'Bookings over 30 days',
        'bookings' => '{0} None|{1} 1 booking|[2,*] :count bookings',
        'rate' => ':percent% of page openings',
        'occupancy' => 'Occupancy in :month',
        'occupancy_value' => ':percent% (:taken days out of :days)',
        'revenue' => 'Revenue for :month',
        'no_revenue' => 'No accepted stay',
    ],
    'space' => [
        'next_booking' => 'Next: :date',
        // Dupliquer une offre (décision 2026-12-11-dupliquer-une-offre).
        'duplicate' => 'Duplicate',
        'duplicated' => 'Offer duplicated: the copy is a draft in “My offers”.',
        'copy_suffix' => '(copy)',
        // Partager une offre (décision 2026-12-11-partager-une-offre).
        'share' => 'Share on WhatsApp',
        'share_text' => '“:title” on :app: :link',
        // Exporter le calendrier (décision 2026-12-11-exporter-le-calendrier).
        'calendar_export' => 'Export the calendar',
        // Les conséquences de la suppression (« supprimer l'offre formulaire mettre une description qui explique les conséquences »).
        'remove_text' => 'It will no longer appear in « My listings », searches or favourites: no one will be able to see or book it. If it is in a pack, its place is freed. You will not be able to get it back.',
        'remove_archive' => 'To take it down only for a while, archive it instead.',
        'remove_promotion' => 'Its promotion, paid until :date, will be lost.',
        'remove_promotion_paused' => 'Its promotion, paused while the account is suspended, will be lost.',
        'remove_title' => 'Delete the listing',
        'remove' => 'Delete',
        'remove_confirm' => 'Delete this offer?',
        'removed' => 'Offer deleted.',
        'photos_count' => '{0} No photos|{1} :count photo|[2,*] :count photos',
        'information' => 'Information',
        'information_description' => 'Photos, description, price and address',
        'statistics' => 'Statistics',
        'views' => 'Views',
        'clicks' => 'Clicks',
        'saves' => 'Favourites',
        'rating' => 'Rating',
        'reviews' => '{0} no reviews|{1} :count review|[2,*] :count reviews',
        'no_reviews' => 'No reviews',
        'public' => 'View',
        'extend' => 'Extend the subscription',
        'choose' => 'Choose a subscription',
        'bookings' => 'Bookings',
        'messages' => 'Messages',
        // Ses notifications d'avis (décision 2026-12-07-invitations-avis-sejour).
        'reviews_link' => 'Reviews',
        'messages_count' => '{0} No messages|{1} :count message|[2,*] :count messages',
    ],
    // La ligne en tête de « Info » d'une notification qui concerne une offre (décision 2026-12-06-info-lien-offre-partout).
    'info_line' => 'Offer',
    // « Offre » dans le filtre « Concerne » des notifications (décision 2026-12-06-filtre-offre-ou-partenaire).
    'notify_subject' => 'Offer',
];
