<?php

// Offers, common to every domain (decision 2026-11-18-offres-et-domaines).

return [
    // Montrer les dates occupées (décision 2026-11-29-consentements).
    'show_taken_dates' => 'Belegte Daten anzeigen',
    'show_taken_dates_help' => 'Im Buchungskalender. Ausgeschaltet werden belegte Daten nicht ausgegraut, und eine Buchung für diese Daten wird abgelehnt.',
    // Quand l'adresse est montrée (décision 2026-11-29-consentements).
    'address_visibility' => 'Wann die Adresse angezeigt wird',
    'address_visibility_help' => 'Andere Mitglieder sehen immer die Stadt.',
    'address_visibilities' => [
        'always' => 'Immer, auf der Angebotsseite',
        'accepted' => 'Nach einer angenommenen Buchung',
        'never' => 'Nie',
    ],
    // Pas encore identifié : le bouton de « Mes logements » ouvre l'identification (décision 2026-11-29-offres-des-membres-identifies).
    'identify_to_add' => 'Identität bestätigen, um hinzuzufügen',
    // L'entrée du menu ⋮ de « Mes offres » (décision 2026-12-02-mes-offres-ajouter-en-menu).
    'add_in_menu' => 'Hinzufügen',
    // La barre du bas de « Mes offres » (décision 2026-12-02-barre-mes-offres).
    'section' => ['notifications' => 'Benachrichtigungen'],
    'singular' => 'Angebot',
    'plural' => 'Angebote',
    'title' => 'Angebote',
    'navigation_group' => 'Angebote',
    'owner' => 'Anbieter',
    'title_field' => 'Titel',
    'description' => 'Beschreibung',
    'category' => 'Kategorie',
    'country' => 'Land',
    'price_currency_help' => 'In der Währung des Landes des Angebots.',
    'price' => 'Preis',
    'currency' => 'Währung',
    'address' => 'Adresse',
    'address_country' => 'Die Adresse muss im Land des Angebots liegen.',
    'address_help' => 'Aus den Adressen Ihres Kontos gewählt.',
    'status' => 'Status',
    // Une demande en cours verrouille le statut et le retrait (décision 2026-11-22-logement-verrouille-par-demandes).
    'accepted_locked' => 'Dieses Angebot hat eine angenommene Buchung: Es kann erst nach dem Ende des Aufenthalts oder der Besichtigung gelöscht oder archiviert werden. Hat die Buchung noch nicht begonnen, kann sie zuerst auf ihrer Seite storniert werden.',
    // Retirer une annonce (contrat 2026-12-23-supprimer-ou-archiver-une-annonce).
    // L'effacement d'une annonce supprimée (même contrat).
    'purge' => [
        'done' => '{0} Kein Angebot entfernt.|{1} 1 Angebot entfernt.|[2,*] :count Angebote entfernt.',
        'notice' => 'Gelöscht am :deleted. Endgültig entfernt ab dem :date, unwiderruflich.',
    ],
    'pending_refused' => '{1} 1 ausstehende Buchung wird abgelehnt und der Gast benachrichtigt.|[2,*] :count ausstehende Buchungen werden abgelehnt und die Gäste benachrichtigt.',
    // Les confirmations du back-office (contrat 2026-12-24-annonce-supprimee-ou-restauree-par-l-equipe).
    'team' => [
        'delete_many_title' => 'Ausgewählte Angebote löschen',
        'restore_many_title' => 'Ausgewählte Angebote wiederherstellen',
        'owner_told' => 'Der Anbieter wird benachrichtigt.',
        'owners_told' => 'Die Anbieter werden benachrichtigt.',
        'promotions_lost' => '{1} 1 Angebot verliert seine Hervorhebung.|[2,*] :count Angebote verlieren ihre Hervorhebung.',
        'restored_draft' => 'Es kommt als Entwurf zurück, ohne seine Hervorhebung.',
        'restored_status' => 'Es kommt mit dem Status „:status“ zurück, ohne seine Hervorhebung.',
        'restored_many' => 'Veröffentlichte Angebote kommen als Entwurf zurück, die anderen behalten ihren Status; keines erhält seine Hervorhebung zurück.',
    ],
    'status_refuses' => 'Als Entwurf oder archiviert: :notice',
    'published_at' => 'Veröffentlicht am',
    'photos' => 'Fotos',
    'photos_help' => 'Das erste ist das Hauptfoto. JPEG, PNG oder WebP, mindestens :pixels px breit.',
    'attributes' => 'Merkmale',
    'deactivated_help' => 'Das Stay-Team hat dieses Inserat deaktiviert: Nur das Team kann es wieder online stellen. Die Details stehen unter Nachrichten.',
    // Sous « Statut », selon ce qu'elle a en cours (décision 2026-12-22-statut-sans-effet-sur-les-packs).
    'status_keeps' => [
        'pack' => 'Als Entwurf oder archiviert behält das Inserat seinen Platz im Paket, dessen Laufzeit weiterläuft. Um den Platz freizugeben, entfernen Sie es aus dem Paket.',
        'promotion' => 'Als Entwurf oder archiviert behält das Inserat seine Hervorhebung, deren Laufzeit weiterläuft.',
        'both' => 'Als Entwurf oder archiviert behält das Inserat seinen Platz im Paket und seine Hervorhebung, deren Laufzeiten weiterlaufen. Um den Platz freizugeben, entfernen Sie es aus dem Paket.',
    ],
    // La consigne à qui publie (contrat 2026-12-22-suspension-et-reservations).
    'no_payment_before_arrival' => 'Verlangen Sie keine Zahlung vor der Ankunft.',
    'statuses' => [
        'draft' => 'Entwurf',
        'published' => 'Veröffentlicht',
        'archived' => 'Archiviert',
        'deactivated' => 'Vom Team deaktiviert',
    ],
    'one_per_account' => 'Ihr Konto hat bereits ein Angebot.',
    'category_resource' => [
        'singular' => 'Kategorie',
        'plural' => 'Kategorien',
        'name' => 'Name',
        'slug' => 'Slug',
        'slug_help' => 'Bei der Erstellung aus dem Namen erzeugt; er ändert sich nicht mehr.',
        'position' => 'Position',
        'offers_count' => 'Angebote',
        'parent' => 'Übergeordnete Kategorie',
        'parent_none' => 'Keine (Hauptkategorie)',
        'children' => 'Unterkategorien',
        'cycle' => 'Eine Kategorie kann nicht unter sich selbst oder eine ihrer Unterkategorien gestellt werden.',
        'has_children' => 'Diese Kategorie hat Unterkategorien: Löschen oder verschieben Sie diese zuerst.',
    ],
    'form' => [
        'create_title' => 'Hinzufügen: :label',
        'edit_title' => 'Bearbeiten: :label',
        'save' => 'Speichern',
        'saved' => 'Gespeichert.',
    ],
    'browse' => [
        'empty' => 'In diesem Land wurde noch kein Angebot veröffentlicht.',
    ],
    'list' => [
        // Le filtre de « Mes annonces » (contrat 2026-12-18-mise-en-avant-par-packs).
        'filter_promotion' => 'Hervorhebung',
        // Sur la carte de « Mes offres » et sous « Réservations » de sa page (décision 2026-12-12-en-attente-en-cours).
        'pending_short' => '{1} :count ausstehend|[2,*] :count ausstehend',
        'ongoing_short' => '{1} :count laufend|[2,*] :count laufend',
        // Le nombre de la liste, sous les filtres (décision 2026-11-22-listes-nombre-en-tete).
        'count' => '{0} Keine Angebote|{1} :count Angebot|[2,*] :count Angebote',
        // Au-delà de 1000, dans la recherche (décision 2026-11-25-recherche-plus-de-1000).
        'count_over' => 'Mehr als :count Angebote',
        // Le nombre des favoris (décision 2026-11-25-nombre-favoris).
        'favorites_count' => '{0} Keine Favoriten|{1} :count Favorit|[2,*] :count Favoriten',
        // Le nombre de vues, sur les cartes du propriétaire (décision 2026-11-25-compteurs-offres).
        'views' => '{0} Keine Aufrufe|{1} :count Aufruf|[2,*] :count Aufrufe',
        // Décision 2026-12-02-mes-offres-avis-favoris.
        'saves' => '{0} Nicht gemerkt|{1} :count Mal gemerkt|[2,*] :count Mal gemerkt',
        'empty' => 'Noch nichts.',
        'view' => 'Ansehen',
        'create' => 'Hinzufügen',
        'confirm' => 'Dieses Angebot entfernen?',
        'remove' => 'Entfernen',
        'removed' => 'Angebot entfernt.',
        // Publiée, hors de sa période d'affichage (décision 2026-12-03-mes-offres-periode-affichage).
        'published_from' => 'Ab :date',
        'not_shown' => 'Nicht angezeigt',
        'expired_on' => 'Abgelaufen am :date',
        // Publiée, sa fin dans la pastille (décision 2026-12-03-offre-publiee-jusqu-au), raccourcie comme celle d'un partenaire
        // (décision 2026-12-17-offre-expire-le).
        'published_until' => 'Läuft am :date ab',
        'expires_today' => 'Läuft heute ab',
        'expires_tomorrow' => 'Läuft morgen ab',
        'expires_in' => 'Läuft in :count Tagen ab',
        // Publier, dépublier (décision 2026-11-23-publier-depublier-menu).
        'publish' => 'Veröffentlichen',
        'published' => 'Angebot veröffentlicht.',
        'unpublish' => 'Zurückziehen',
        'unpublished' => 'Angebot wieder als Entwurf gespeichert.',
        'unpublish_confirm' => 'Dieses Angebot wieder als Entwurf speichern? :notice',
    ],
    // Vedette et favoris (décision 2026-11-19-contrat-vedette-favoris).
    'featured_until' => 'Hervorgehoben bis',
    'featured' => 'Hervorgehoben',
    'views_count' => 'Aufrufe',
    'clicks_count' => 'Klicks',
    'featured_help' => 'Sein Paket „Hervorgehoben“ und dessen Ende: das Inserat steht bis einschließlich zu diesem Tag im Block „Hervorgehoben“ der Startseite und oben in der Suche. Der Anbieter kauft es als Paket.',
    'boosted_until' => 'In der Region hervorgehoben bis',
    'boosted_help' => 'Sein Paket „In der Region hervorgehoben“ und dessen Ende: das Inserat steht bis einschließlich zu diesem Tag vorne im Karussell seiner Region auf der Startseite und in der Suche seiner Region, nach den hervorgehobenen Anzeigen. Der Anbieter kauft es als Paket.',
    'favorites' => [
        'title' => 'Meine Favoriten',
        'empty' => 'Noch keine Favoriten. Tippen Sie auf das Herz eines Angebots, um es hier wiederzufinden.',
        'own_offer' => 'Sie können Ihr eigenes Angebot nicht zu Ihren Favoriten hinzufügen.',
    ],
    // Merklisten (décision 2026-11-27-listes-de-favoris).
    'wishlists' => [
        'default_name' => 'Favoriten',
        'recent' => 'Zuletzt angesehen',
        'count' => '{0} Keine Angebote|{1} :count Angebot|[2,*] :count Angebote',
        'empty' => 'Noch keine Angebote in dieser Liste.',
        'choose' => 'In einer Liste speichern',
        'create' => 'Liste erstellen',
        'create_submit' => 'Erstellen',
        'name' => 'Name der Liste',
        'list' => 'Liste',
        'rename' => 'Umbenennen',
        'rename_title' => 'Liste umbenennen',
        'save' => 'Speichern',
        'renamed' => 'Liste umbenannt.',
        'delete' => 'Löschen',
        'delete_title' => 'Liste löschen',
        'delete_text' => 'Die Liste wird gelöscht; die Angebote bleiben online und in Ihren anderen Listen.',
        'deleted' => 'Liste gelöscht.',
        'remove' => 'Entfernen',
        'remove_confirm' => 'Dieses Angebot aus der Liste entfernen?',
        'removed' => 'Angebot aus der Liste entfernt.',
        // « Enregistrer dans une liste » (décision 2026-12-01-panneau-favoris-servi).
        'none' => 'Noch keine Listen.',
        'saved' => 'In „:name“ gespeichert.',
        'created' => 'In der neuen Liste gespeichert.',
        'too_many' => 'Sie haben bereits :max Listen: Speichern Sie das Angebot in einer davon.',
    ],
    // Section « Accès » du back-office (décision 2026-11-19-acces-avis-backoffice).
    'access' => 'Zugang',
    // Décision 2026-11-23-offre-paye-a-partir-du.
    'starts_at' => 'Bezahlt ab',
    'starts_help' => 'Wenn die Zahlung angewendet wird (Seite Anwendung), ist das Angebot erst ab diesem Datum für andere sichtbar; leer: sofort.',
    // Les dates d'une offre, celles de son pack (décision 2026-12-17-periode-lue-sur-le-pack).
    'pack_period_help' => 'Die seines Pakets: Sie ändern sich mit ihm (Kauf, Verlängerung).',
    'expires_at' => 'Bezahlt bis',
    'expires_help' => 'Wenn die Zahlung angewendet wird (Seite Anwendung), ist das Angebot nach diesem Datum für andere nicht mehr sichtbar; leer: nicht sichtbar.',
    'reviews' => 'Bewertungen',
    // Onglets de l'offre dans le back-office (décision 2026-11-19-ombre-coeur-onglets-offre).
    'tabs' => [
        'stats' => 'Statistiken',
        'listing' => 'Allgemein',
        'price' => 'Preis',
        'rules' => 'Regeln',
        'informations' => 'Informationen',
        'location' => 'Lage',
    ],
    // Filtres de la vitrine (décision 2026-11-19-contrat-filtres-vitrine).
    'filters' => [
        'city' => 'Stadt',
        'price' => 'Preis',
        'identified' => 'Verifiziertes Mitglied',
        'any' => 'Alle',
        'yes' => 'Ja',
        'no' => 'Nein',
    ],
    // Adresse saisie (décision 2026-11-19-contrat-adresse-offre-recherche).
    'street' => 'Straße',
    'street_help' => 'Geben Sie mindestens 3 Zeichen ein: Bekannte Adressen werden vorgeschlagen.',
    'zip' => 'Postleitzahl',
    'city' => 'Stadt',
    // Indications sur l'adresse (décision 2026-11-19-description-adresse-offre).
    'show_address' => 'Adresse anzeigen',
    'show_address_help' => 'Sonst zeigt die Seite des Angebots seinen Standort nicht.',
    // Le bien et la transaction, en lecture seule en édition (décision 2026-12-19-bien-et-transaction-fixes).
    'fixed_on_edit' => 'Bei der Erstellung der Anzeige gewählt: ändert sich nicht mehr.',
    'phone' => 'Kontakttelefon',
    'contact_help' => 'Wird dem Gast in seiner Buchung angezeigt, sobald sie angenommen ist; leer, die Ihres Kontos.',
    'indication' => 'Wegbeschreibung',
    'indication_placeholder' => 'Z. B. hinter dem Markt, blaues Tor',
    // Blocs d'informations (décision 2026-11-19-contrat-offer-informations).
    'informations' => [
        'label' => 'Informationen',
        'add' => 'Information hinzufügen',
        'panel_submit' => 'Übernehmen',
        'remove' => 'Löschen',
        'title' => 'Titel',
        'title_placeholder' => 'Z. B. Anreise, Parken, Haustiere',
        'description' => 'Beschreibung',
        'help' => 'Blöcke mit praktischen Informationen, jeder mit einem Titel: Anreise, Parken, Hausregeln…',
    ],
    // Langue de saisie (décision 2026-11-19-contrat-langue-saisie-allemand).
    'content_locale' => [
        'step' => 'Sprache',
        'label' => 'Sprache der Eingabe',
        'help' => 'In welcher Sprache bearbeiten Sie dieses Inserat? Eine zu übersetzende Sprache ist mit dem Originaltext vorausgefüllt.',
        'original' => 'Originalsprache',
        'translated' => 'übersetzt',
        'to_translate' => 'zu übersetzen',
    ],
    // Titres des sections de la fiche, servis avec elles (décision 2026-11-19-sections-construites-laravel).
    // « Publiée par » sur la fiche (décision 2026-11-25-fiche-publiee-par).
    'publisher' => [
        'name' => 'Veröffentlicht von',
        'since' => 'Mitglied seit',
        'identified' => 'Verifiziert',
        'yes' => 'Ja',
        'no' => 'Nein',
    ],
    // « 3 avis », avant la liste complète des avis (décision 2026-11-25-liste-avis-titre-nombre).
    'reviews_count' => '{1} :count Bewertung|[2,*] :count Bewertungen',
    // Hors de sa période d'affichage, pour les autres (décision 2026-12-03-offre-hors-periode-fiche).
    // Une annonce en tête par son abonnement de mise en avant (décision 2026-12-20-annonce-sponsorisee).
    'sponsored' => 'Gesponsert',
    'unavailable' => [
        'text' => 'Dieses Angebot ist derzeit nicht verfügbar.',
        'tag' => 'Nicht verfügbar',
    ],
    'section_titles' => [
        'availability' => 'Verfügbarkeit',
        'publisher' => 'Anbieter',
        'description' => 'Beschreibung',
        'location' => 'Lage',
        'facts' => 'Merkmale',
        'rules' => 'Regeln',
        'reviews' => 'Bewertungen',
    ],
    // Bouton de la barre fixe de sa propre offre (décision 2026-11-19-fiche-bouton-modifier).
    'edit' => 'Bearbeiten',
    // Groupes du menu du profil (décision 2026-11-19-contrat-reservations-logements-profil).
    'profile_groups' => [
        'traveler' => 'Kundenbereich',
        'host' => 'Anbieterbereich',
    ],
    // Die Seite eines Angebots, geöffnet über seine Karte in « Meine Angebote » (Entscheidung 2026-12-05-page-offre).
    // Les événements du calendrier exporté d'une offre (décision 2026-12-11-exporter-le-calendrier).
    'calendar_export' => [
        'stay' => 'Aufenthalt gebucht',
        'visit' => 'Besichtigung',
        'blocked' => 'Nicht verfügbar',
    ],
    // La qualité de l'annonce (décision 2026-12-11-qualite-de-l-annonce).
    'quality' => [
        'title' => 'Anzeige zu :percent % vollständig',
        'photos' => '{1} Noch 1 Foto hinzufügen|[2,*] Noch :count Fotos hinzufügen',
        'description' => 'Beschreiben Sie die Unterkunft ausführlicher (mindestens :count Zeichen)',
        'surface' => 'Geben Sie die Fläche an',
        'features' => 'Geben Sie die Ausstattung an',
        'address' => 'Geben Sie die Adresse an',
    ],
    // Les statistiques d'une offre (décision 2026-12-11-statistiques-offre).
    'stats' => [
        // Les deux zones de mise en avant de l'accueil, sur 30 jours (décision 2026-12-20-statistiques-zones-mises-en-avant).
        // Ses vues dans le carrousel de sa région (décision 2026-12-20-vues-carrousel-region).
        'zone_region' => 'Karussell der Region in 30 Tagen',
        'zone_featured' => 'Block „Im Fokus“ in 30 Tagen',
        'zone_boosted' => 'In der Region hervorgehoben in 30 Tagen',
        // Apparitions : tiré dans le carrousel, vu ou non ; puis ses vues, en milieu de ligne (décision 2026-12-20-apparitions-et-vues).
        'drawn' => '{0} Keine Einblendung|{1} :count Einblendung|[2,*] :count Einblendungen',
        'seen' => '{0} keine Ansicht|{1} :count Ansicht|[2,*] :count Ansichten',
        // « Vues » plutôt qu'« apparitions » (« faire pareil pour apparition en vues »).
        'appearances' => '{0} Keine Ansicht|{1} :count Ansicht|[2,*] :count Ansichten',
        // « Clics » plutôt qu'« ouvertures » (« renommer ouvertures en clics »).
        'openings' => '{0} kein Klick|{1} :count Klick|[2,*] :count Klicks',
        'recent' => ':total insgesamt · :month in 30 Tagen',
        'conversion' => 'Buchungen in 30 Tagen',
        'bookings' => '{0} Keine|{1} 1 Buchung|[2,*] :count Buchungen',
        'rate' => ':percent % der Seitenaufrufe',
        'occupancy' => 'Belegung im :month',
        'occupancy_value' => ':percent % (:taken von :days Tagen)',
        'revenue' => 'Einnahmen im :month',
        'no_revenue' => 'Kein angenommener Aufenthalt',
    ],
    'space' => [
        'next_booking' => 'Nächste: :date',
        // Dupliquer une offre (décision 2026-12-11-dupliquer-une-offre).
        'duplicate' => 'Duplizieren',
        'duplicated' => 'Angebot dupliziert: Die Kopie ist ein Entwurf in „Meine Angebote“.',
        'copy_suffix' => '(Kopie)',
        // Partager une offre (décision 2026-12-11-partager-une-offre).
        'share' => 'Auf WhatsApp teilen',
        'share_text' => '„:title“ auf :app: :link',
        // Exporter le calendrier (décision 2026-12-11-exporter-le-calendrier).
        'calendar_export' => 'Kalender exportieren',
        // Les conséquences de la suppression (« supprimer l'offre formulaire mettre une description qui explique les conséquences »).
        'remove_text' => 'Es erscheint nicht mehr in « Meine Angebote », in Suchen oder Favoriten: Niemand kann es mehr sehen oder buchen. Ist es in einem Paket, wird sein Platz frei. Sie können es nicht wiederherstellen.',
        'remove_archive' => 'Um es nur vorübergehend zu entfernen, archivieren Sie es stattdessen.',
        'remove_promotion' => 'Seine Hervorhebung, bezahlt bis :date, geht verloren.',
        'remove_promotion_paused' => 'Seine Hervorhebung, pausiert während der Sperrung des Kontos, geht verloren.',
        'remove_title' => 'Angebot löschen',
        'remove' => 'Löschen',
        'remove_confirm' => 'Dieses Angebot löschen?',
        'removed' => 'Angebot gelöscht.',
        'photos_count' => '{0} Keine Fotos|{1} :count Foto|[2,*] :count Fotos',
        'information' => 'Informationen',
        'information_description' => 'Fotos, Beschreibung, Preis und Adresse',
        'statistics' => 'Statistiken',
        'views' => 'Aufrufe',
        'clicks' => 'Klicks',
        'saves' => 'Favoriten',
        'rating' => 'Bewertung',
        'reviews' => '{0} keine Bewertungen|{1} :count Bewertung|[2,*] :count Bewertungen',
        'no_reviews' => 'Keine Bewertungen',
        'public' => 'Ansehen',
        'extend' => 'Abonnement verlängern',
        'choose' => 'Abonnement wählen',
        'bookings' => 'Buchungen',
        'messages' => 'Nachrichten',
        // Ses notifications d'avis (décision 2026-12-07-invitations-avis-sejour).
        'reviews_link' => 'Bewertungen',
        'messages_count' => '{0} Keine Nachrichten|{1} :count Nachricht|[2,*] :count Nachrichten',
    ],
    // La ligne en tête de « Info » d'une notification qui concerne une offre (décision 2026-12-06-info-lien-offre-partout).
    'info_line' => 'Angebot',
    // « Offre » dans le filtre « Concerne » des notifications (décision 2026-12-06-filtre-offre-ou-partenaire).
    'notify_subject' => 'Angebot',
];
