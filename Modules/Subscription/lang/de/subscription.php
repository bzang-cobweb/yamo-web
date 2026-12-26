<?php

// Abonnements (Entscheidung 2026-12-03-abonnements).
return [
    // Le motif d'une demande refusée parce que son compte est vidé.
    'account_deleted' => 'Das Konto wurde gelöscht.',
    // Le motif d'un paiement en attente refusé d'office.
    'target_deleted' => [
        'offer' => 'Die Anzeige wurde gelöscht. Falls Sie bereits bezahlt haben, kontaktieren Sie uns.',
        'partner' => 'Der Partner wurde gelöscht. Falls Sie bereits bezahlt haben, kontaktieren Sie uns.',
    ],
    'navigation_group' => 'Zahlungen',
    'label' => 'Abonnement',
    // Sur sa carte de « Messages », en attente de paiement (décision 2026-12-10-carte-abonnement-comme-fil).
    'card_pending' => 'Zahlung ausstehend',
    'plural' => 'Abonnements',
    'free' => 'Kostenlos',
    'status' => [
        'pending' => 'Zahlung ausstehend',
        'validated' => 'Bestätigt',
        'refused' => 'Abgelehnt',
        'cancelled' => 'Storniert',
    ],
    'methods' => [
        'orange_money' => 'Orange Money',
        'mtn_momo' => 'MTN MoMo',
        'bank_transfer' => 'Banküberweisung',
        'cash' => 'Bargeld',
        'other' => 'Andere',
    ],
    'fields' => [
        'name' => 'Name',
        'member' => 'Mitglied',
        'reference' => 'Referenz',
        'type' => 'Typ',
        'user' => 'Angefragt von',
        'status' => 'Status',
        'months' => 'Dauer',
        'amount' => 'Betrag',
        'payment_method' => 'Zahlungsmittel',
        'payment_reference' => 'Transaktionsreferenz',
        'validation_message' => 'Nachricht an den Anbieter',
        'period' => 'Erhaltener Zeitraum',
        'processed_by' => 'Bearbeitet von',
        'processed_at' => 'Bearbeitet am',
        'refusal_reason' => 'Ablehnungsgrund',
        'created_at' => 'Angefragt am',
    ],
    'types' => [
        'offer' => 'Angebot',
        'partner' => 'Partner',
        'pack' => 'Paket',
        'offer_featured' => 'Hervorgehobenes Angebot',
        'offer_boosted' => 'In der Region hervorgehobenes Angebot',
        'partner_featured' => 'Hervorgehobener Partner',
    ],
    'months' => '{1} :count Monat|[2,*] :count Monate',
    'choose' => 'Wählen Sie ein Abonnement.',
    'actions' => [
        'validate' => 'Zahlung bestätigen',
        'validate_confirm' => 'Ist die Zahlung eingegangen? Die Anzeige wird verlängert und der Anbieter benachrichtigt.',
        'validated' => 'Zahlung bestätigt, Anzeige verlängert.',
        'refuse' => 'Ablehnen',
        'refused' => 'Abonnement abgelehnt, der Anbieter wurde benachrichtigt.',
    ],
    'help' => [
        'payment_reference' => 'Die Nummer der Mobile-Money-Transaktion oder Überweisung, um sie später wiederzufinden.',
        'validation_message' => 'Optional. Wird dem Anbieter im Verlauf unter « Abonnement bestätigt » gesendet. Die Transaktionsreferenz bleibt intern.',
        'refusal_reason' => 'Wird dem Anbieter gesendet: zum Beispiel « Keine Zahlung mit dieser Referenz erhalten ».',
    ],
    'notify' => [
        'greeting' => 'Hallo :name,',
        'salutation' => 'Das :app-Team',
        // L'abonnement, en tête du texte (décision 2026-12-04-notification-abonnement).
        // Une demande dans le fil : sa fin d'affichage d'alors.
        // Une étape validée du fil : sa fin d'affichage.
        'until' => 'bis :date',
        'plan' => 'Abonnement: :duration · :amount',
        'open' => 'Ansehen',
        'requested' => [
            'title' => 'Abonnementanfrage',
            'body' => 'Um « :title » um :duration zu verlängern, zahlen Sie :amount mit der Referenz :reference im Verwendungszweck. Die Anzeige wird nach Zahlungseingang verlängert.',
            'body_pack' => 'Um „:title“ für :duration zu aktivieren, zahlen Sie :amount mit der Referenz :reference. Das Paket beginnt, sobald die Zahlung eingegangen ist.',
            'body_promotion' => 'Um „:title“ für :duration hervorzuheben, zahlen Sie :amount mit der Referenz :reference als Verwendungszweck. Die Hervorhebung startet oder verlängert sich, sobald die Zahlung eingegangen ist.',
            'body_team' => 'Zahlung erwartet von :name für „:title“, :duration: :amount, Referenz :reference.',
        ],
        'validated' => [
            'title' => 'Abonnement bestätigt',
            'body' => 'Zahlung erhalten: « :title » wird bis zum :date angezeigt.',
            'body_paused' => 'Zahlung für „:title“ erhalten.',
            'body_pack' => 'Zahlung erhalten: „:title“ läuft bis :date.',
            'body_promotion' => 'Zahlung erhalten: „:title“ ist bis zum :date hervorgehoben.',
        ],
        'refused' => [
            'title' => 'Abonnement abgelehnt',
            'body' => 'Die Zahlung für die Verlängerung von « :title » (Referenz :reference) wurde nicht bestätigt: :reason',
            'body_pack' => 'Die Zahlung für „:title“ (Referenz :reference) wurde nicht bestätigt: :reason',
        ],
        'cancelled' => [
            'title' => 'Verlängerung storniert',
            'body' => 'Die unbezahlte Verlängerung von „:title“ (Referenz :reference) wurde storniert. Es ist nichts zu zahlen.',
        ],
    ],
    // Les rappels d'un pack (contrat 2026-12-22-rappels-de-fin-de-pack) : bientôt terminé, terminé, premier achat impayé.
    'reminder' => [
        // Sur la carte de « Messages » : « Abonnement · Rappel ».
        'card' => 'Erinnerung',
        'action' => 'Erinnern',
        'action_today' => 'Heute bereits erinnert',
        'action_heading' => 'Erinnerung senden?',
        'action_to' => 'An :name, per E-Mail und SMS gemäß den Einstellungen, und in der Unterhaltung des Pakets:',
        'action_never' => 'Für dieses Paket wurde noch keine Erinnerung gesendet.',
        'action_last' => 'Letzte Erinnerung: :date.',
        'action_send' => 'Senden',
        'action_sent' => 'Erinnerung gesendet.',
        'action_nothing' => 'Für dieses Paket gibt es nichts mehr zu erinnern.',
        'button' => 'Ansehen',
        'sent' => ':count Paket-Erinnerung(en) gesendet.',
        'extend' => 'Sie können es in der App verlängern.',
        'extend_promotion' => 'Sie können sie in der App verlängern.',
        'renewal' => 'Die Zahlung für die Verlängerung ist noch nicht bestätigt: :amount, mit der Referenz :reference als Verwendungszweck. Falls Sie bereits bezahlt haben, ignorieren Sie diese Nachricht.',
        'ending' => [
            'title' => 'Endet bald',
            'pack' => '„:title“ endet am :date.',
            'partner' => 'Das Abonnement von „:title“ endet am :date.',
            'promotion' => 'Die Option „:kind“ für „:title“ endet am :date.',
            'effect_offers' => '{1} Das Angebot darin wird nicht mehr angezeigt.|[2,*] Die :count Angebote darin werden nicht mehr angezeigt.',
            'effect_partner' => 'Der Partner wird dann nicht mehr angezeigt.',
            'effect_kept' => [
                'offer_featured' => 'Das Angebot bleibt sichtbar, wird aber nicht mehr hervorgehoben.',
                'offer_boosted' => 'Das Angebot bleibt sichtbar, wird aber in der Region nicht mehr hervorgehoben.',
                'partner_featured' => 'Der Partner bleibt sichtbar, wird aber nicht mehr hervorgehoben.',
            ],
        ],
        'last_day' => [
            'title' => 'Endet heute',
            'pack' => '„:title“ endet heute, am :date.',
            'partner' => 'Das Abonnement von „:title“ endet heute, am :date.',
            'promotion' => 'Die Option „:kind“ für „:title“ endet heute, am :date.',
        ],
        'payment' => [
            'title' => 'Zahlung ausstehend',
            'body' => 'Die Zahlung für „:title“ ist noch nicht bestätigt: :amount, mit der Referenz :reference als Verwendungszweck. Alles startet nach Zahlungseingang. Falls Sie bereits bezahlt haben, ignorieren Sie diese Nachricht.',
            'body_promotion' => 'Die Zahlung für die Option „:kind“ für „:title“ ist noch nicht bestätigt: :amount, mit der Referenz :reference als Verwendungszweck. Alles startet nach Zahlungseingang. Falls Sie bereits bezahlt haben, ignorieren Sie diese Nachricht.',
        ],
    ],
    // « Prolonger » sur la carte d'une offre ou d'un partenaire, et son message.
    // La page de l'abonnement d'une offre ou d'un partenaire (décision 2026-12-04-page-abonnement).
    'history' => [
        'menu' => 'Abonnement',
        'title' => 'Abonnement',
        'empty' => 'Noch kein Abonnement: Die kostenlose Zeit läuft, danach bietet « Verlängern » die Abonnements an.',
        'detail' => 'Referenz :reference · :date',
        'period' => 'Vom :from bis :to',
        'pending' => 'Mit der Referenz :reference als Verwendungszweck zu bezahlen. Die Anzeige wird verlängert, sobald die Zahlung eingegangen ist.',
    ],
    // Les lignes d'« Info » d'une notification d'abonnement (décision 2026-12-04-info-reference-abonnement).
    'info' => [
        // Le menu ⋮ d'une conversation d'abonnement, et le titre de son panneau (décision 2026-12-09-info-paiement).
        'menu' => 'Zahlung',
        'valid_until' => 'Gültig bis',
    ],
    // Les messages d'un abonnement (décision 2026-12-04-messages-abonnement).
    'message' => [
        'title' => 'Nachricht',
        'write' => 'Schreiben',
        'form_title' => 'An das Team schreiben',
        'field' => 'Ihre Nachricht',
        'placeholder' => 'Ihre Nachricht an das Team…',
        'about' => 'Referenz :reference',
        'submit' => 'Senden',
        'sent' => 'Nachricht gesendet.',
        'subject' => 'Nachricht zum Abonnement :reference',
        'reply' => 'Antworten',
        'list' => 'Nachrichten',
        'none' => 'Keine Nachrichten.',
        'reply_field' => 'Ihre Antwort',
        'awaiting_filter' => 'Unbeantwortete Nachrichten',
        'replied' => 'Antwort gesendet.',
    ],
    // Les compteurs du menu au back-office : « Abonnements » et « Packs ».
    'badge' => [
        'pending' => '{1} :count wartet auf Zahlung|[2,*] :count warten auf Zahlung',
        'unread' => '{1} :count Paket mit ungelesenen Nachrichten|[2,*] :count Pakete mit ungelesenen Nachrichten',
    ],
    'extend' => 'Verlängern',
    // L'étape de confirmation de l'abonnement d'un partenaire (décision 2026-12-16-abonnement-partenaire-confirmation).
    'confirm' => [
        'pack_pending_text' => 'Ihr Paket ist gespeichert und das Inserat hat darin seinen Platz. Bezahlen Sie es mit der Referenz unten: es startet, sobald die Zahlung eingegangen ist. Sie finden diese Angaben unter „Meine Pakete“.',
        'pack_validated_text' => 'Ihr Paket hat begonnen.',
        'pending_title' => 'Bestätigung',
        'pending_text' => 'Ihre Anfrage ist erfasst. Bezahlen Sie sie mit der Referenz unten: Die Anzeige beginnt oder verlängert sich nach Zahlungseingang. Diese Angaben finden Sie auch im Verlauf des Abonnements.',
        'validated_title' => 'Bestätigung',
        'validated_text' => 'Ihr Partner wird während seiner Laufzeit in der App angezeigt.',
    ],
    'form' => [
        // Le texte du formulaire « Abonnement » d'un partenaire, comme celui de « Packs » (décision
        // 2026-12-16-abonnement-partenaire-texte).
        'partner_intro' => 'Ein Abonnement zeigt Ihren Partner während seiner Laufzeit in der App an. Ein kostenpflichtiges Abonnement wird außerhalb der App bezahlt; die Anzeige beginnt oder verlängert sich nach Zahlungseingang.',
        // Le titre du panneau d'un partenaire (décision 2026-12-16-partenaire-choisir-un-abonnement).
        'choose_title' => 'Abonnement',
        'field' => 'Abonnement',
        'ended' => 'Derzeit nicht angezeigt.',
        // Jamais affiché, sans dates (décision 2026-12-05-formules-pas-encore-affiche).
        // Fini sans abonnement encore (décision 2026-12-05-pas-affiche-sans-abonnement).
        'not_subscribed' => 'Derzeit nicht angezeigt.',
        'never' => 'Noch nicht angezeigt.',
        'payment' => 'Ein kostenpflichtiges Abonnement wird außerhalb der App bezahlt: Referenz und Zahlungsanweisungen kommen in Ihre Benachrichtigungen, die Anzeige wird nach Zahlungseingang verlängert.',
        'submit' => 'Dieses Abonnement wählen',
        'sent' => 'Abonnement gewählt. Ist es kostenpflichtig, finden Sie Referenz und Zahlungsanweisungen in Ihren Benachrichtigungen.',
        // Un partenaire : le formulaire rechargé montre la référence et le paiement (décision 2026-12-16-abonnement-partenaire-confirmation).
        'chosen' => 'Abonnement gewählt.',
    ],
    'plans' => [
        'label' => 'Abonnement',
        'plural' => 'Abonnements',
        'type' => 'Für',
        'country' => 'Land',
        'months' => 'Dauer (Monate)',
        'price' => 'Preis',
        'active' => 'Angeboten',
        'help_price' => 'In der Währung des Landes. 0: kostenlos, sofort verlängert.',
        'help_active' => 'Deaktiviert erscheint er weder unter Preise noch bei der Auswahl eines Abonnements; laufende Abonnements und Pakete bleiben sichtbar.',
        'starts_at' => 'Angeboten ab',
        'expires_at' => 'Angeboten bis',
        'help_period' => 'Ab diesem Datum angeboten.',
        'help_expires_at' => 'Leer: ohne Ende, unbegrenzt angeboten. Außerhalb des Zeitraums erscheint er weder unter Preise noch bei der Auswahl eines Abonnements; laufende Abonnements und Pakete bleiben sichtbar.',
        'period' => 'Zeitraum',
        'period_between' => 'Vom :from bis :until',
        'period_from' => 'Ab :date, ohne Ende',
        'period_until' => 'Bis :date',
        // Décision 2026-12-13-formule-une-seule-fois.
        'once_per_target' => 'Nur einmal pro Angebot oder Partner',
        'once_per_target_short' => 'Nur einmal',
        'help_once_per_target' => 'Aktiviert: Ein Angebot oder Partner, der es schon hatte, sieht es nicht mehr unter den angebotenen Abonnements.',
        'unique' => 'Für diesen Typ und dieses Land gibt es bereits ein Abonnement dieser Dauer und Anzahl Angebote.',
    ],
    // Des jours ajoutés par l'équipe (contrat 2026-12-23-ajouter-des-jours-a-un-pack).
    'days' => [
        'title' => 'Tage hinzugefügt',
        'count' => '{1} :count Tag|[2,*] :count Tage',
        // Dans le fil, où Stay signe déjà.
        'added_in_thread' => [
            'pack' => '„:title“ um :days verlängert.',
            'partner' => 'Abonnement von „:title“ um :days verlängert.',
            'promotion' => 'Hervorhebung „:kind“ von „:title“ um :days verlängert.',
        ],
        // En e-mail et SMS.
        'added' => [
            'pack' => 'Das :app-Team hat „:title“ um :days verlängert.',
            'partner' => 'Das :app-Team hat das Abonnement von „:title“ um :days verlängert.',
            'promotion' => 'Das :app-Team hat die Hervorhebung „:kind“ von „:title“ um :days verlängert.',
        ],
        'end' => [
            'pack' => 'Es endet jetzt am :date.',
            'partner' => 'Es endet jetzt am :date.',
            'promotion' => 'Sie endet jetzt am :date.',
        ],
        'restarted' => [
            'pack' => 'Es läuft wieder, bis zum :date.',
            'partner' => 'Es läuft wieder, bis zum :date.',
            'promotion' => 'Sie läuft wieder, bis zum :date.',
        ],
        'action' => 'Tage hinzufügen',
        'submit' => 'Hinzufügen',
        'field' => 'Anzahl der Tage',
        'ends' => 'Ende des Pakets',
        'reason' => 'Grund',
        'reason_help' => 'Nur für das Team: Das Mitglied sieht ihn nicht.',
        'paused' => 'pausiert: Die restlichen Tage folgen bei der Reaktivierung',
        'to' => '{1} :name wird je nach Einstellungen per E-Mail und SMS sowie in der Unterhaltung des Pakets benachrichtigt.|[2,*] :name werden je nach Einstellungen per E-Mail und SMS sowie in der Unterhaltung des Pakets benachrichtigt.',
        'to_suspended' => '{1} :name ist gesperrt: Die Nachricht wartet in der Unterhaltung des Pakets, ohne E-Mail oder SMS.|[2,*] :name sind gesperrt: Die Nachricht wartet in der Unterhaltung des Pakets, ohne E-Mail oder SMS.',
        'to_nobody' => 'Niemand wird benachrichtigt: Kein Konto liest die Unterhaltung dieses Pakets.',
        'done' => 'Tage hinzugefügt.',
        'changed' => 'Nichts wurde hinzugefügt: Dieses Paket hat sich inzwischen geändert. Prüfen Sie sein Ende.',
        'date' => 'Datum',
        'by' => 'Von',
    ],
    'user_plural' => 'Abonnements der Mitglieder',
    'pack' => [
        // Sa page au back-office (contrat 2026-12-22-page-packs-back-office).
        'admin' => [
            'plural' => 'Pakete',
            'places' => 'Plätze',
            'state' => 'Zustand',
            'plan' => 'Aktuelles Abonnement',
            'contents' => 'Inhalt',
            'open' => 'Paket ansehen',
        ],
        'delete_title' => 'Paket löschen',
        'offers_link' => 'Angebote',
        // Le titre de la liste des offres d'un pack, le nom du pack dessous (décision 2026-12-15-pack-offres-titre-offres).
        'offers_title' => 'Angebote im Paket',
        'members' => 'Angebote im Paket',
        'offers' => '{1} :count Angebot|[2,*] :count Angebote',
        'open' => 'Angebote ansehen',
        'no_offer' => 'Kein Angebot in diesem Paket: Fügen Sie welche hinzu.',
        'remove_text' => 'Sein Platz in „:pack“ wird frei. Es wird erst wieder angezeigt, wenn es in ein Paket kommt.',
        'remove_one' => 'Aus dem Paket entfernen',
        'mine' => 'Meine Pakete',
        'page_title' => 'Paket',
        'title' => '{1} Paket :count Angebot|[2,*] Paket :count Angebote',
        'occupied' => '{1} :used/:count Angebot|[2,*] :used/:count Angebote',
        'until' => 'Bis :date',
        'ended_on' => 'Beendet am :date',
        'extended_until' => 'Verlängert bis :date',
        'paused' => 'Pausiert',
        'running' => 'Läuft',
        'per_month' => ':price / Monat',
        'count' => '{0} Kein Paket|{1} :count Paket|[2,*] :count Pakete',
        'running_until' => 'Läuft bis :date',
        // Ses pastilles, comme celles d'un partenaire (décision 2026-12-17-pastilles-des-packs).
        'expires_on' => 'Läuft am :date ab',
        'expires_in' => 'Läuft in :count Tagen ab',
        'expires_tomorrow' => 'Läuft morgen ab',
        'expires_today' => 'Läuft heute ab',
        'expired_on' => 'Abgelaufen am :date',
        'ended' => 'Beendet',
        'count_running' => '{0} Kein laufendes Paket|{1} :count laufendes Paket|[2,*] :count laufende Pakete',
        'line_pending' => '{1} :count ausstehend|[2,*] :count ausstehend',
        'line_running' => '{1} :count laufend|[2,*] :count laufend',
        'empty' => 'Noch kein Paket.',
        'add' => 'Angebote hinzufügen',
        // Le titre de son panneau (« formulaire ajouter des offres titre du panel sélectionner des offres »).
        'add_title' => 'Angebote auswählen',
        'offers_field' => 'Angebote',
        'offers_placeholder' => 'Angebote wählen',
        'free_places' => '{0} Kein freier Platz|{1} :count freier Platz|[2,*] :count freie Plätze',
        'choose' => 'Wählen Sie angebotene Angebote.',
        'too_many' => '{0} Kein freier Platz mehr.|{1} Nur ein freier Platz.|[2,*] Höchstens :count freie Plätze.',
        'add_submit' => 'Hinzufügen',
        'added' => 'Angebote zum Paket hinzugefügt.',
        'removed' => 'Angebot aus dem Paket entfernt.',
        'remove_confirm' => 'Dieses Angebot aus dem Paket entfernen? Es wird nicht mehr angezeigt, bis es einem Paket beitritt.',
        'free_for' => '{1} Kostenlos testen für :count Monat|[2,*] Kostenlos testen für :count Monate',
        'per_item' => 'Also :price pro Angebot',
        'items' => '{1} :count Angebot|[2,*] :count Angebote',
        'places' => '{1} :count freier Platz · bis :date|[2,*] :count freie Plätze · bis :date',
        'used' => '{1} Paket · :used von :count Angebot|[2,*] Paket · :used von :count Angeboten',
        'max_items' => 'Anzahl Angebote',
        'help_max_items' => 'Wie viele Angebote ein Abonnement dieses Tarifs abdeckt; 1 für einen Partner.',
        // Acheter un pack (contrat 2026-12-14-acheter-un-pack).
        'awaiting_payment' => 'Zahlung ausstehend',
        'refused' => 'Abgelehnt',
        'buy' => 'Paket nehmen',
        // Le bouton du bas de « Mes packs », vers « Packs » : on vient d'abord comparer (« renomme en Voir les packs »).
        'see' => 'Pakete ansehen',
        'buy_one' => 'Dieses Paket nehmen',
        'buy_text' => 'Sie erhalten die Referenz und die Zahlungshinweise. Das Paket beginnt, sobald die Zahlung eingegangen ist, für einen Monat.',
        'buy_free_text' => 'Sie beginnt heute.',
        'buy_free_submit' => 'Kostenlose Testphase starten',
        // « Prendre un pack » depuis la page d'une offre (décision 2026-12-16-prendre-un-pack-depuis-une-offre).
        'no_room' => 'Keines Ihrer Pakete hat Platz für dieses Angebot.',
        'available' => '{1} :count Paket verfügbar|[2,*] :count Pakete verfügbar',
        // « Les packs » depuis « Mes packs » (décision 2026-12-16-les-packs-en-panneau).
        'taken' => 'Paket genommen. Ist es kostenpflichtig, finden Sie Referenz und Zahlung unter „Meine Pakete“.',
        'buy_new' => 'Neues Paket nehmen',
        'name_help' => 'Geben Sie Ihrem Paket einen Namen, um es unter Ihren Paketen leicht wiederzufinden. Sie können ihn auf seiner Seite ändern.',
        'plan_field' => 'Paket',
        'save' => 'Speichern',
        // La confirmation suit un pack payant : elle donne sa référence et le paiement (décision
        // 2026-12-18-prendre-un-pack-confirmation).
        'taken_for_offer' => 'Paket genommen, das Angebot ist darin.',
        'bought' => 'Paket angefragt: Referenz und Zahlung finden Sie unter „Meine Pakete“.',
        'bought_free' => 'Kostenlose Testphase gestartet: Fügen Sie Ihre Angebote unter „Meine Pakete“ hinzu.',
        'choose_title' => 'Paket wählen',
        'choose_submit' => 'Zum Paket hinzufügen',
        'extend' => 'Dieses Paket verlängern',
        'view' => 'Paket ansehen',
        'thread' => 'Nachrichten',
        'none' => 'In keinem Paket',
        'menu_rename' => 'Umbenennen',
        'menu_delete' => 'Löschen',
        'name_label' => 'Name',
        'places_used' => '{1} :used/:count Platz|[2,*] :used/:count Plätze',
        'rename' => 'Paket umbenennen',
        'rename_submit' => 'Speichern',
        'renamed' => 'Paket umbenannt.',
        'delete' => 'Paket löschen',
        'delete_confirm' => 'Dieses Paket löschen? Anfrage, Zahlungen und Nachrichten mit dem Team werden gelöscht, und seine Angebote verlassen es. Das ist endgültig.',
        'deleted' => 'Paket gelöscht.',
    ],
    // La page « Tarifs » (décision 2026-12-04-page-tarifs).
    'pricing' => [
        // L'entrée du menu ⋮ de « Mes offres » et « Mes partenaires » (décision 2026-12-04-menu-abonnements).
        'menu' => 'Preise',
        // Celui des partenaires, dans « Espace partenaire » et en titre de leur liste (décision 2026-12-17-tarifs-partenaires-abonnements).
        'partner_menu' => 'Abonnements',
        'from' => 'Ab :price pro Monat',
        'per_month' => ':price pro Monat',
        'trial_short' => 'Kostenlos testen',
        'saving' => '−:percent %',
        'trial' => '{1} Kostenlos testen für :count Monat|[2,*] Kostenlos testen für :count Monate',
        'title' => 'Preise',
        // Le titre de « Tarifs » des offres : leurs abonnements sont des packs (« renommer titre tarifs par packs »).
        'offer_title' => 'Pakete',
        'type' => 'Für',
        'types' => [
            'offer' => 'Angebote',
            'partner' => 'Partner',
            'offer_featured' => 'Hervorgehoben',
            'offer_boosted' => 'In der Region hervorgehoben',
            'partner_featured' => 'Hervorgehobener Partner',
        ],
        'empty' => 'Derzeit wird kein Abonnement angeboten.',
        'intro' => 'Ein bezahltes und bestätigtes Abonnement, um angezeigt zu werden.',
        // En tête de « Packs » : à quoi sert un pack (« afficher un message qui indique à quoi sert un pack »).
        // Avec son paiement (« mentionner aussi le paiement d'un pack »), en deux phrases (« texte trop long »).
        'offer_intro' => 'Ein Paket bündelt Ihre Angebote und zeigt sie während seiner Laufzeit an. Ein kostenpflichtiges Paket wird außerhalb der App bezahlt und beginnt nach Zahlungseingang.',
    ],
    // Hervorheben eines Inserats, über Pakete (Vertrag 2026-12-18-mise-en-avant-par-packs).
    // Supprimer l'abonnement d'un partenaire ou d'une annonce (décision 2026-12-18-supprimer-abonnement-partout).
    'delete' => [
        'title' => 'Abonnement löschen',
        'confirm' => 'Dieses Abonnement löschen? Die Anfrage, die Zahlungen und die Nachrichten mit dem Team werden gelöscht. Dies ist endgültig.',
        'done' => 'Abonnement gelöscht.',
    ],
    // Annuler une prolongation en attente (contrat 2026-12-23-annuler-une-prolongation-impayee).
    'cancel_extension' => [
        'title' => 'Verlängerung stornieren',
        'confirm_pack' => 'Ihr Paket ändert sich nicht. Wenn Sie schon bezahlt haben, stornieren Sie nicht: Schreiben Sie uns über „Nachrichten“.',
        'confirm' => 'Ihr aktuelles Abonnement ändert sich nicht. Wenn Sie schon bezahlt haben, stornieren Sie nicht: Schreiben Sie uns über „Nachrichten“.',
        'done' => 'Verlängerung storniert.',
        'processed' => 'Diese Anfrage wurde bereits bearbeitet: Sie kann nicht mehr storniert werden.',
    ],
    'promotion' => [
        'none' => 'Noch kein Abonnement',
        'extend' => 'Abonnement verlängern',
        'view' => 'Inserat ansehen',
        'chosen' => 'Tarif gewählt.',
        'pending_text' => 'Ihre Anfrage ist gespeichert. Bezahlen Sie sie mit der Referenz unten: die Hervorhebung startet oder verlängert sich, sobald die Zahlung eingegangen ist. Sie finden diese Angaben auf der Seite des Inserats.',
        'validated_text' => 'Ihr Inserat ist während der Laufzeit hervorgehoben.',
        'submit' => 'Diesen Tarif wählen',
        'offer_featured' => [
            'label' => 'Hervorgehoben',
            'title' => 'Abonnement Hervorgehoben',
            'intro' => 'Ihr Inserat erscheint während der Laufzeit im Block „Hervorgehoben“ der Startseite und oben in der Suche. Dieses Abo gilt nur für dieses Inserat: Es kann nicht auf ein anderes übertragen werden. Ihr Inserat muss veröffentlicht und angezeigt sein (in einem laufenden Paket), um hervorgehoben zu werden. Ein kostenpflichtiger Tarif wird außerhalb der App bezahlt; die Hervorhebung startet oder verlängert sich, sobald die Zahlung eingegangen ist.',
            // Le bloc « Aucun abonnement pour l'instant » de sa page : à quoi sert l'abonnement, en détail (décision
            // 2026-12-19-mise-en-avant-explication).
            'details' => "Mit diesem Abo wird Ihre Anzeige während der gewählten Dauer hervorgehoben:\n• sie erscheint im Block „Im Fokus“ oben auf der Startseite, den alle Besucher ihres Landes sehen; die Anzeigen dieses Blocks werden bei jeder Anzeige zufällig aus den hervorgehobenen gezogen: Gibt es mehr als Plätze, ist Ihre nicht jedes Mal dabei;\n• sie steht in der Suche ganz oben, vor den anderen Anzeigen.\nDieses Abo gilt nur für dieses Inserat: Es kann nicht auf ein anderes übertragen werden.\nIhr Inserat muss veröffentlicht und angezeigt sein (in einem laufenden Paket), um hervorgehoben zu werden.\nEin kostenpflichtiges Angebot wird außerhalb der App mit seiner Referenz bezahlt, und die Hervorhebung beginnt nach Zahlungseingang.",
            'buy' => 'Hervorheben',
            'until' => 'Hervorgehoben bis :date',
        ],
        'offer_boosted' => [
            'label' => 'In der Region hervorgehoben',
            'title' => 'Abonnement In der Region hervorgehoben',
            'intro' => 'Ihr Inserat steht während der Laufzeit vorne im Karussell seiner Region auf der Startseite und in der Suche seiner Region, nach den Anzeigen „Im Fokus“. Dieses Abo gilt nur für dieses Inserat: Es kann nicht auf ein anderes übertragen werden. Ihr Inserat muss veröffentlicht und angezeigt sein (in einem laufenden Paket), um hervorgehoben zu werden. Ein kostenpflichtiger Tarif wird außerhalb der App bezahlt; die Hervorhebung startet oder verlängert sich, sobald die Zahlung eingegangen ist.',
            // Le bloc « Aucun abonnement pour l'instant » de sa page : à quoi sert l'abonnement, en détail (décision
            // 2026-12-19-mise-en-avant-explication).
            'details' => "Mit diesem Abo wird Ihre Anzeige während der gewählten Dauer in ihrer Region hervorgehoben:\n• sie steht ganz vorne im Karussell ihrer Region auf der Startseite, das Besucher sehen, die in dieser Region suchen;\n• sie steht in der Suche ihrer Region ganz oben, direkt nach den Anzeigen „Im Fokus“;\n• sie bleibt dort vor den anderen Anzeigen der Region; die hervorgehobenen Anzeigen werden bei jeder Anzeige zufällig untereinander gezogen: Gibt es mehr als Plätze, ist Ihre nicht jedes Mal dabei.\nDieses Abo gilt nur für dieses Inserat: Es kann nicht auf ein anderes übertragen werden.\nIhr Inserat muss veröffentlicht und angezeigt sein (in einem laufenden Paket), um hervorgehoben zu werden.\nEin kostenpflichtiges Angebot wird außerhalb der App mit seiner Referenz bezahlt, und die Hervorhebung beginnt nach Zahlungseingang.",
            'buy' => 'In der Region hervorheben',
            'until' => 'In der Region hervorgehoben bis :date',
        ],
        'partner_featured' => [
            'label' => 'Hervorgehoben',
            'title' => 'Abo Hervorgehoben',
            'intro' => 'Ihr Partner steht während der Laufzeit vorne im Partner-Karussell der Startseite und auf der Seite „Partner“. Er muss angezeigt sein (sein Abo läuft), um hervorgehoben zu werden. Ein kostenpflichtiger Tarif wird außerhalb der App bezahlt; die Hervorhebung startet oder verlängert sich, sobald die Zahlung eingegangen ist.',
            // Wozu das Abo dient, ausführlich, über seinen Angeboten (Vertrag 2026-12-20-partenaire-en-vedette).
            'details' => "Mit diesem Abo wird Ihr Partner während der gewählten Dauer hervorgehoben:\n• er steht vorne im Partner-Karussell der Startseite, das alle Besucher seines Landes sehen; die hervorgehobenen Partner werden bei jeder Anzeige zufällig untereinander gezogen: Gibt es mehr als Plätze, ist Ihrer nicht jedes Mal dabei;\n• er steht vorne auf der Seite „Partner“.\nEr muss angezeigt sein (sein Abo läuft), um hervorgehoben zu werden.\nEin kostenpflichtiges Angebot wird außerhalb der App mit seiner Referenz bezahlt, und die Hervorhebung beginnt nach Zahlungseingang.",
            'buy' => 'Hervorheben',
            'until' => 'Hervorgehoben bis :date',
            'view' => 'Partner ansehen',
            'pending_text' => 'Ihre Anfrage ist gespeichert. Bezahlen Sie sie mit der Referenz unten: die Hervorhebung beginnt oder verlängert sich nach Zahlungseingang. Sie finden diese Angaben auf der Seite des Partners unter „Hervorgehoben“.',
            'validated_text' => 'Ihr Partner wird während der Laufzeit hervorgehoben.',
        ],
    ],
];
