<?php

// Réservations et visites (décision 2026-11-19-contrat-reservations).

return [
    // Les coordonnées d'une demande, une fois acceptée (décision 2026-11-29-consentements).
    'contact_after_acceptance' => 'Sichtbar, sobald die Buchung angenommen ist',
    'types' => ['stay' => 'Aufenthalt', 'visit' => 'Besichtigung'],
    'actions' => ['stay' => 'Buchen', 'visit' => 'Besichtigung buchen', 'any' => 'Buchen'],
    'statuses' => ['pending' => 'Ausstehend', 'accepted' => 'Angenommen', 'refused' => 'Abgelehnt', 'cancelled' => 'Storniert',
        // Enregistrées chaque nuit par booking:complete et booking:expire (décisions 2026-11-22-statut-termine-enregistre
        // et 2026-11-22-statut-expire-enregistre).
        'completed' => 'Abgeschlossen', 'expired' => 'Abgelaufen'],
    // Les libellés des lignes d'une demande (décision 2026-11-20-lignes-demande).
    'lines' => [
        'whatsapp' => 'WhatsApp',
        'whatsapp_write' => 'Schreiben',
        'review' => 'Ihre Bewertung',
        'member' => 'Gast',
        'contact' => 'Kontaktdaten',
        'phone' => 'Telefon',
        'email' => 'E-Mail',
        'address' => 'Adresse',
        'guests' => 'Personen',
        'price' => 'Preis',
        'price_per' => 'Preis pro :unit',
        'rent' => 'Monatsmiete',
        'rent_net' => 'Monatsmiete (ohne Nebenkosten)',
        'days' => 'Dauer',
        'total' => 'Gesamt',
        'total_without_charges' => 'Gesamt (ohne Nebenkosten)',
        'charges' => 'Monatliche Nebenkosten',
        'discount' => 'Rabatt',
        'deposit' => 'Kaution',
        'deposit_months' => '{0} :count Monate Kaution|{1} :count Monat Kaution|[2,*] :count Monate Kaution',
        'advance_months' => '{0} :count Monate Vorauszahlung|{1} :count Monat Vorauszahlung|[2,*] :count Monate Vorauszahlung',
    ],
    // Les dates d'une demande, libellé et valeur (décision 2026-11-20-heures-arrivee-depart).
    'dates' => [
        'arrival' => 'Anreise',
        'departure' => 'Abreise',
        'visit' => 'Besichtigung',
        'from' => ':date ab :time',
        'until' => ':date bis :time',
    ],
    'period' => [
        'stay' => 'vom :from bis :to',
        'visit' => 'am :date',
        // Une visite avec une seconde date proposée.
    ],
    'own_offer' => 'Sie können Ihr eigenes Angebot nicht buchen.',
    // Le bouton d'une demande terminée, et de l'invitation à donner son avis (décision 2026-11-22-avis-apres-demande-terminee).
    // La sortie de booking:complete (décision 2026-11-22-statut-termine-enregistre).
    'completed_count' => ':count Buchung(en) als abgeschlossen markiert.',
    // La sortie de booking:expire (décision 2026-11-22-statut-expire-enregistre).
    'expired_count' => ':count Buchung(en) als abgelaufen markiert.',
    // Inviter à donner son avis depuis la page d'une demande terminée (décision 2026-11-22-inviter-avis-depuis-la-demande).
    'invite_review' => [
        'button' => 'Zur Bewertung einladen',
        'title' => 'Zur Bewertung einladen',
        'submit' => 'Einladung senden',
        'sent' => 'Einladung gesendet.',
        // Facultatif, joint à l'invitation (décision 2026-12-08-inviter-avis-message).
        'message' => 'Nachricht',
        'not_possible' => 'Der Gast kann nicht eingeladen werden: die Buchung ist nicht beendet oder er hat bereits bewertet.',
    ],
    'review_cta' => 'Bewertung abgeben',
    'expired' => 'Diese Buchung ist abgelaufen: ihr Datum ist vorbei.',
    'not_cancellable' => 'Diese Buchung kann nicht mehr storniert werden.',
    // Sur la fiche du back-office, annulée tardivement (contrat 2026-12-25-annulation-tardive).
    'cancellation' => ['late' => 'Kurzfristige Stornierung'],
    // Qui a annulé, au back-office (`BookingCancellationEnum`).
    'cancellation_reasons' => [
        'guest' => 'Durch den Gast',
        'host' => 'Durch den Anbieter',
        'account_closed' => 'Durch :app: Konto geschlossen',
        'account_deleted' => 'Konto vom Mitglied gelöscht',
        'account_suspended' => 'Durch :app: Konto gesperrt',
        'offer_deactivated' => 'Durch :app: Angebot deaktiviert',
        'guest_absent' => 'Durch den Anbieter: Der Gast ist nicht gekommen',
        'no_access' => 'Durch den Gast: Er konnte nicht übernachten',
        'no_access_visit' => 'Durch den Gast: Er konnte nicht besichtigen',
    ],
    'already_answered' => 'Diese Buchung wurde bereits beantwortet.',
    // Modifiée depuis l'ouverture du panneau (décision 2027-01-01-repondre-a-ce-qu-on-a-lu).
    'answer_changed' => 'Der Gast hat seine Anfrage gerade geändert. Schließen Sie dieses Fenster und lesen Sie sie erneut, bevor Sie antworten.',
    'not_editable' => 'Diese Buchung wurde bereits beantwortet: Sie kann nicht mehr geändert werden.',
    'unavailable' => 'Diese Daten sind nicht verfügbar: Bitte wählen Sie andere Tage.',
    'accept_unavailable' => 'Diese Daten sind bereits durch einen angenommenen Aufenthalt oder einen gesperrten Tag belegt: Die Buchung kann nicht angenommen werden.',
    'overlap_refusal' => 'Diese Daten sind bereits vergeben.',
    'offer_unavailable' => 'Das Angebot ist nicht mehr verfügbar.',
    // Sous le titre de la page d'une notification de demande (décision 2026-12-08-notification-demande-sans-menu).
    'thread_type' => 'Buchung',
    'form' => [
        // Le titre du panneau « Modifier » (décision 2026-12-10-modifier-reservation-titre).
        'edit_panel' => ['stay' => 'Aufenthalt ändern', 'visit' => 'Besichtigung ändern'],
        // La règle d'annulation, en note (décision 2026-12-10-reservation-regle-annulation).
        // La règle de l'annonce, en jours (décision 2026-12-25-regle-d-annulation-en-jours) ; une visite : 1 jour.
        'cancel_rule' => [
            'stay' => '{1} Sie können sie bis 1 Tag vor der Ankunft stornieren.|[2,*] Sie können sie bis :count Tage vor der Ankunft stornieren.',
            'visit' => 'Sie können sie bis 1 Tag vor der Besichtigung stornieren.',
            'any' => '{1} Sie können sie bis 1 Tag vor der Ankunft oder Besichtigung stornieren.|[2,*] Sie können einen Aufenthalt bis :count Tage vor der Ankunft stornieren, eine Besichtigung bis 1 Tag vorher.',
        ],
        // Dans « Récapitulatif », quand ce délai est déjà passé (décision 2027-01-01-ne-plus-pouvoir-annuler-dit-avant) ; 1 jour :
        // une demande modifiée le jour de son arrivée.
        'cancel_too_late' => '{1} Ihre Ankunft ist heute: Sobald die Buchung angenommen ist, können Sie sie nicht mehr stornieren.|[2,*] Ihre Ankunft ist in weniger als :count Tagen: Sobald die Buchung angenommen ist, können Sie sie nicht mehr stornieren.',
        'cancel_rule_start' => ['stay' => 'der Ankunft', 'visit' => 'der Besichtigung'],
        'stay_title' => 'Buchen',
        'visit_title' => 'Besichtigung buchen',
        // Une meublée : séjour ou visite au choix (décision 2026-12-06-contrat-vente).
        'any_title' => 'Buchen',
        'type' => 'Ich frage an',
        'types' => ['stay' => 'Einen Aufenthalt', 'visit' => 'Eine Besichtigung'],
        'sent_any' => 'Buchung gesendet. Der Anbieter antwortet Ihnen; Sie finden sie unter « Meine Buchungen ».',
        'submit_any' => 'Buchung senden',
        'check_in' => 'Anreisedatum',
        'check_out' => 'Abreisedatum',
        'visit_date' => 'Wunschdatum',
        'guests' => 'Gäste',
        'message' => 'Nachricht',
        'message_placeholder' => 'Stellen Sie sich vor, nennen Sie Ihre Wünsche…',
        'price_help' => ':price.',
        // Le prix avant l'envoi (décision 2026-12-10-prix-des-reserver).
        'price_help_deposit' => ':price · Kaution: :deposit.',
        // La seconde étape d'un séjour (contrat 2026-12-28-total-avant-envoi).
        'total_title' => 'Zusammenfassung',
        'discount_line' => ':percent % Rabatt',
        'move_in_help' => 'Miete: :rent · beim Einzug: :parts, also :total.',
        'and' => ' und ',
        'without_charges' => ' (ohne Nebenkosten)',
        'submit_stay' => 'Buchung senden',
        'submit_visit' => 'Buchung senden',
        'sent_stay' => 'Aufenthaltsbuchung gesendet. Sie finden sie mit dem Gesamtbetrag unter „Meine Buchungen“.',
        'sent_visit' => 'Besichtigungsbuchung gesendet. Der Anbieter antwortet Ihnen.',
        'pending_exists' => 'Sie haben für dieses Angebot bereits eine ausstehende Buchung.',
        'own_overlap' => 'Sie haben für dieses Angebot bereits eine Buchung an diesen Daten.',
        'edit_title' => ':Request ändern',
        'save' => 'Speichern',
        'updated' => ':Request geändert.',
        'edit' => 'Ändern',
        'too_far' => 'Wählen Sie ein Datum innerhalb der nächsten :days Tage.',
        // Réductions (décision 2026-12-11-reductions-semaine-mois).
        'discount' => 'Rabatt: :list.',
        'discount_from' => ':percent % ab :days Tagen',
        // Durée minimum (décision 2026-12-11-duree-minimum-et-prevenance).
        'min_days' => 'Aufenthalt von mindestens :days Tagen.',
        'max_guests_help' => 'Höchstens :count, Kinder eingeschlossen.',
        'max_guests' => '{1} Diese Unterkunft bietet Platz für höchstens :count Gast.|[2,*] Diese Unterkunft bietet Platz für höchstens :count Gäste.',
        // Jamais le jour même (décision 2026-12-25-pas-de-reservation-le-jour-meme).
        'too_early' => 'Wählen Sie ein Datum ab dem :date.',
    ],
    'answer' => [
        'title' => 'Auf die Buchung antworten',
        'guest' => 'Angefragt von',
        'dates' => 'Daten',
        'answer' => 'Ihre Antwort',
        'accept' => 'Annehmen',
        'refuse' => 'Ablehnen',
        'refusal_message' => 'Nachricht',
        // Le message d'une acceptation (décision 2026-11-22-accepter-avec-message).
        'acceptance_message' => 'Nachricht',
        'accept_other_visits' => '{1} Auch die andere Besichtigung an diesem Tag annehmen|[2,*] Auch die :count anderen Besichtigungen an diesem Tag annehmen',
        'accept_other_visits_short' => 'Auch die anderen Besichtigungen an diesem Tag annehmen',
        'submit' => 'Antwort senden',
        'accepted' => ':Request angenommen.',
        'refused' => ':Request abgelehnt.',
        'sent' => 'Antwort gesendet.',
    ],
    'cancel' => [
        // Le titre du panneau (décision 2026-12-10-annuler-visite-titre).
        'panel' => ['stay' => 'Aufenthalt stornieren', 'visit' => 'Besichtigung stornieren'],
        'label' => ':Request stornieren',
        'confirm' => 'Diese Buchung stornieren? Der Anbieter wird benachrichtigt.',
        'done' => ':Request storniert.',
        // Depuis la page de la demande (décision 2026-11-21-annuler-depuis-le-detail).
        'button' => 'Stornieren',
        'message' => 'Nachricht',
        'message_placeholder' => 'Erklären Sie, warum Sie stornieren…',
        // Ce que lit l'annonceur avant d'annuler, puis, tardive, ce que verra l'autre (contrat 2026-12-25-annulation-tardive).
        'host_note' => 'Eine Stornierung ist endgültig. Die Daten sind dann wieder frei: Sperren Sie sie im Kalender, wenn die Unterkunft nicht verfügbar ist.',
        'late' => '{1} Weniger als eine Stunde vor :start:|[2,*] Weniger als :count Stunden vor :start:',
        'late_days' => '{1} Weniger als einen Tag vor :start:|[2,*] Weniger als :count Tage vor :start:',
        'late_host' => 'Der Gast sieht, dass die Stornierung kurzfristig ist.',
    ],
    'list' => [
        // Sous « Filtres », la liste et sa période (décision 2026-12-18-filtres-sous-titre-periode).
        'filters_period' => [
            'mine' => ['today' => 'Meine Buchungen heute', 'upcoming' => 'Meine kommenden Buchungen', 'past' => 'Meine vergangenen Buchungen'],
            'received' => ['today' => 'Erhaltene Buchungen heute', 'upcoming' => 'Kommende erhaltene Buchungen', 'past' => 'Vergangene erhaltene Buchungen'],
        ],
        // Le nombre de la liste, sous les filtres (décision 2026-11-22-listes-nombre-en-tete).
        'count' => '{0} Keine Buchungen|{1} :count Buchung|[2,*] :count Buchungen',
        'mine' => 'Meine Buchungen',
        'mine_empty' => 'Noch keine Buchungen.',
        'received' => 'Erhaltene Buchungen',
        'received_empty' => 'Noch keine Buchungen erhalten.',
        'guests' => ':count Gast/Gäste',
        'guests_count' => '{1} :count Gast|[2,*] :count Gäste',
        // L'échéance d'une réservation acceptée, en pastille (décision 2026-12-12-pastille-echeance-hote-voyageur).
        'when' => [
            'arrival_today' => 'Anreise heute',
            'arrival_tomorrow' => 'Anreise morgen',
            'arrival_in' => '[2,*] Anreise in :count Tagen',
            'departure_today' => 'Abreise heute',
            'ongoing' => 'Laufend',
            'visit_today' => 'Besichtigung heute',
            'visit_tomorrow' => 'Besichtigung morgen',
            'visit_in' => '[2,*] Besichtigung in :count Tagen',
        ],
    ],
    // Der Verlauf einer Anfrage (Entscheidung 2026-11-20-suivi-demande).
    'history' => [
        'received' => ':Request gesendet',
        'accepted' => ':Request angenommen',
        'refused' => ':Request abgelehnt',
        'cancelled' => ':Request storniert',
        'updated' => ':Request geändert',
    ],
    // Le titre de la page d'une demande (décision 2026-11-22-detail-titre-sejour-visite).
    'detail_title' => ['stay' => 'Aufenthaltsbuchung', 'visit' => 'Besichtigungsbuchung'],
    // Une demande terminée, sur sa carte de « Messages » (décision 2026-12-09-carte-demande-statut).
    'card_completed' => ['stay' => 'Aufenthalt beendet', 'visit' => 'Besichtigung beendet'],
    'card_expired' => ['stay' => 'Aufenthaltsbuchung abgelaufen', 'visit' => 'Besichtigungsbuchung abgelaufen'],
    // Le titre de la barre du haut de la page d'une demande (décision 2026-11-22-detail-titre-compose-et-dates).
    'detail' => ['mine' => 'Meine Buchung', 'menu_owner' => 'Buchung', 'received' => ':Request erhalten', 'lines_title' => 'Details der :request'],
    // Les messages dans le fil d'une demande (décision 2026-12-04-messages-demande).
    'message' => [
        'write' => 'Schreiben',
        'field' => 'Ihre Nachricht',
        'placeholder' => 'Ihre Nachricht…',
        'submit' => 'Senden',
        'sent' => 'Nachricht gesendet.',
        'subject' => 'Nachricht zu « :title »',
    ],
    'notify' => [
        // Le rappel à l'hôte d'une réservation sans réponse (décision 2026-12-10-delai-de-reponse).
        // Eine unbeantwortet abgelaufene Anfrage, an das Mitglied und den Gastgeber (Entscheidung 2026-12-12-avertir-expiration).
        'expired' => [
            'subject' => 'Ihre :request für „:offer“ ist abgelaufen',
            'body' => 'Der Anbieter hat Ihre :request für „:offer“ (:period) nicht rechtzeitig beantwortet: Sie ist abgelaufen. Sie können eine neue stellen.',
            'sms' => ':app: Ihre :request für „:offer“ ist abgelaufen, der Anbieter hat nicht rechtzeitig geantwortet.',
            'subject_host' => 'Die :request von :guest ist abgelaufen',
            'body_host' => 'Sie haben die :request von :guest für „:offer“ (:period) nicht rechtzeitig beantwortet: Sie ist abgelaufen.',
            'sms_host' => ':app: Die :request von :guest für „:offer“ ist ohne Ihre Antwort abgelaufen.',
            'button' => 'Buchung ansehen',
        ],
        // À la fin d'un SMS de réservation, sa référence (décision 2026-12-12-reference-sms).
        'sms_reference' => 'Ref. :reference',
        // Le type « Réservation » du filtre des notifications (décision 2026-11-24-notifications-types-reservation-partenaire).
        'filter_type' => 'Buchung',
        // Le type d'une notification de demande, par action, sur sa carte et dans le filtre « Type » (décisions
        // 2026-11-22-notification-par-action et 2026-11-22-types-sans-logement) ; `received_own` : sa propre demande.
        // Le type de demande dans chaque titre : « Demande de séjour acceptée » (décision 2026-11-26-titres-type-de-demande).
        'types' => [
            'received' => ':Request erhalten',
            'received_own' => ':Request gesendet',
            'updated' => ':Request geändert',
            'accepted' => ':Request angenommen',
            'refused' => ':Request abgelehnt',
            'cancelled' => ':Request storniert',
        ],
        'filter_rental_type' => 'Transaktion',
        // Le nombre de personnes d'une demande, dans le texte de la carte.
        'days' => '{1} :count Tag|[2,*] :count Tage',
        'people' => '{1} :count Person|[2,*] :count Personen',
        'title' => 'Buchung',
        'greeting' => 'Hallo :name,',
        'salutation' => 'Ihr :app-Team',
        'requested' => [
            'subject' => ':Request erhalten: :offer',
            'body' => ':guest hat eine :request für „:offer“ (:period) gesendet.',
            // Sa propre demande, dans le fil du membre (décision 2026-11-21-reservation-comme-notification).
            'own' => 'Sie haben eine :request für „:offer“ (:period) gesendet.',
            // Le texte de la carte (décision 2026-11-22-textes-visite-sejour) ; un séjour, avec les personnes.
            'summary' => 'Eine :request für „:offer“ (:period) wurde erfasst.',
            'summary_stay' => 'Eine :request für „:offer“ (:period, :people) wurde erfasst.',
            'sms' => ':app: :guest hat eine :request für „:offer“ (:period) gesendet. Antworten Sie in der App.',
        ],
        'accepted' => [
            'subject' => ':Request angenommen: :offer',
            'body' => 'Ihre :request für „:offer“ (:period) wurde angenommen.',
            // Sa propre réponse, dans le fil du propriétaire (décision 2026-11-20-reponse-dans-son-fil).
            'own' => 'Sie haben die :request von :guest für „:offer“ (:period) angenommen.',
            // Le texte de la carte, sans le nom de qui agit (décision 2026-11-22-reponse-visite-sejour).
            'summary' => 'Ihre :request für „:offer“ (:period) wurde angenommen.',
            'summary_stay' => 'Ihre :request für „:offer“ (:period, :people) wurde angenommen.',
            'sms' => ':app: Ihre :request für „:offer“ (:period) wurde angenommen.',
        ],
        'refused' => [
            'subject' => ':Request abgelehnt: :offer',
            'body' => 'Ihre :request für „:offer“ (:period) wurde abgelehnt.',
            // Sa propre réponse, dans le fil du propriétaire (décision 2026-11-20-reponse-dans-son-fil).
            'own' => 'Sie haben die :request von :guest für „:offer“ (:period) abgelehnt.',
            // Le texte de la carte, sans le nom de qui agit (décision 2026-11-22-reponse-visite-sejour).
            'summary' => 'Ihre :request für „:offer“ (:period) wurde abgelehnt.',
            'summary_stay' => 'Ihre :request für „:offer“ (:period, :people) wurde abgelehnt.',
            'sms' => ':app: Ihre :request für „:offer“ (:period) wurde abgelehnt.',
        ],
        'cancelled' => [
            'subject' => ':Request storniert: :offer',
            'body' => ':guest hat die :request für „:offer“ (:period) storniert.',
            'own' => 'Sie haben Ihre :request für „:offer“ (:period) storniert.',
            // Le texte de la carte, sans le nom de qui agit (décision 2026-11-22-annulation-visite-sejour).
            'summary' => 'Die :request für „:offer“ (:period) wurde storniert.',
            'summary_stay' => 'Die :request für „:offer“ (:period, :people) wurde storniert.',
            'sms' => ':app: :guest hat die :request für „:offer“ (:period) storniert.',
        ],
        // Annulée par l'annonceur, au client (contrat 2026-12-25-annulation-tardive).
        'cancelled_by_host' => [
            'subject' => ':Request storniert: :offer',
            'body' => 'Zahlen Sie nichts. :late:host hat Ihre :request für „:offer“ (:period) storniert.',
            'own' => 'Sie haben die :request von :guest für „:offer“ (:period) storniert.',
            'sms' => ':app: Zahlen Sie nichts. :late:host hat Ihre :request für „:offer“ (:period) storniert.',
        ],
        // Le séjour n'a pas eu lieu : dit par l'annonceur, au client ; par le client, à l'annonceur (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
        'guest_absent' => [
            'subject' => ':Request storniert: :offer',
            'body' => ':host hat angegeben, dass Sie nicht zu „:offer“ (:period) gekommen sind. Die Buchung ist storniert. Wenn das nicht stimmt, widersprechen Sie bis zum :deadline auf der Seite der Buchung. Ohne Widerspruch kann diese Abwesenheit gezählt und anderen Mitgliedern gezeigt werden.',
            'own' => 'Sie haben angegeben, dass :guest nicht zu „:offer“ (:period) gekommen ist.',
            'sms' => ':app: :host hat angegeben, dass Sie nicht zu „:offer“ (:period) gekommen sind. Wenn das nicht stimmt, widersprechen Sie in der App bis zum :deadline.',
        ],
        'no_access' => [
            'subject' => ':Request storniert: :offer',
            'body' => ':guest hat angegeben, nicht in „:offer“ (:period) übernachtet haben zu können. Die Buchung ist storniert und die restlichen Nächte sind wieder frei. Wenn das nicht stimmt, widersprechen Sie bis zum :deadline auf der Seite der Buchung. Ohne Widerspruch kann diese Abwesenheit gezählt und anderen Mitgliedern gezeigt werden.',
            'own' => 'Sie haben angegeben, dass Sie nicht in „:offer“ (:period) übernachten konnten.',
            'sms' => ':app: :guest konnte nach eigenen Angaben nicht in „:offer“ (:period) übernachten. Wenn das nicht stimmt, widersprechen Sie in der App bis zum :deadline.',
        ],
        // Une visite : pas de nuits (décision 2026-12-26-visite-qui-n-a-pas-eu-lieu).
        'no_access_visit' => [
            'subject' => ':Request storniert: :offer',
            'body' => ':guest hat angegeben, „:offer“ (:period) nicht besichtigt haben zu können. Die Buchung ist storniert. Wenn das nicht stimmt, widersprechen Sie bis zum :deadline auf der Seite der Buchung. Ohne Widerspruch kann diese Abwesenheit gezählt und anderen Mitgliedern gezeigt werden.',
            'own' => 'Sie haben angegeben, dass Sie „:offer“ (:period) nicht besichtigen konnten.',
            'sms' => ':app: :guest konnte „:offer“ (:period) nach eigenen Angaben nicht besichtigen. Wenn das nicht stimmt, widersprechen Sie in der App bis zum :deadline.',
        ],
        // En tête de l'objet, du texte et du SMS d'une annulation tardive.
        'late' => ['subject' => 'Kurzfristige Stornierung ·', 'text' => 'Kurzfristige Stornierung.'],
        // La demande modifiée par le membre (décision 2026-11-21-demande-modifiee-notification).
        'updated' => [
            'subject' => ':Request geändert: :offer',
            'body' => ':guest hat die :request für „:offer“ (:period) geändert.',
            'own' => 'Sie haben Ihre :request für „:offer“ (:period) geändert.',
            'summary' => 'Die :request für „:offer“ wurde geändert (:period).',
            'summary_stay' => 'Die :request für „:offer“ wurde geändert (:period, :people).',
            'sms' => ':app: :guest hat die :request für „:offer“ (:period) geändert. Antworten Sie in der App.',
        ],
        'message' => 'Nachricht: :message',
        'open_app' => 'Ihre Buchungen finden Sie in der App unter „:section“.',
        'type_lower' => ['stay' => 'einen Aufenthalt', 'visit' => 'eine Besichtigung'],
        // L'invitation à donner son avis, le lendemain de la fin (décision 2026-11-22-invitation-avis).
        // Le rappel de la veille (décision 2026-12-02-rappel-la-veille).
        'answer_reminder' => [
            'subject' => 'Die Buchung von :guest wartet auf Ihre Antwort',
            'body' => 'Die Buchung von :guest für „:offer“ (:period) wartet noch auf Ihre Antwort. Sie können sie annehmen oder ablehnen.',
            'button' => 'Antworten',
            'sms' => ':app: Die Buchung von :guest für „:offer“ wartet noch auf Ihre Antwort in der App.',
            'sent' => ':count Antworterinnerung(en) gesendet.',
        ],
        'reminder' => [
            'title' => 'Es ist morgen',
            'subject' => 'Erinnerung: „:offer“ morgen',
            'body' => 'Ihr Aufenthalt in „:offer“ beginnt morgen (:period).',
            'body_visit' => 'Ihre Besichtigung von „:offer“ ist morgen (:period).',
            'body_host' => ':guest kommt morgen in „:offer“ an (:period).',
            'body_host_visit' => ':guest besichtigt „:offer“ morgen (:period).',
            'sms' => ':app: Ihr Aufenthalt in „:offer“ beginnt morgen.',
            'sms_visit' => ':app: Ihre Besichtigung von „:offer“ ist morgen.',
            'sms_host' => ':app: :guest kommt morgen in „:offer“ an.',
            'sms_host_visit' => ':app: :guest besichtigt „:offer“ morgen.',
            // Au client, les instructions d'arrivée (décision 2026-12-11-rappel-instructions-arrivee).
            'arrival' => 'Anreisehinweise: :instructions',
            'sms_arrival' => 'Die Anreisehinweise stehen in der App.',
            'sent' => ':count Erinnerung(en) am Vortag gesendet.',
        ],
        'review' => [
            'title' => 'Ihre Bewertung',
            'subject' => 'Ihre Bewertung von „:offer“',
            'body' => 'Ihr Aufenthalt :period in „:offer“.',
            'body_visit' => 'Ihre Besichtigung von „:offer“ (:period) ist beendet. Geben Sie eine Bewertung ab.',
            'sms' => ':app: Ihr Aufenthalt in „:offer“ ist beendet. Bewerten Sie ihn in der App.',
            'sms_visit' => ':app: Ihre Besichtigung von „:offer“ ist beendet. Bewerten Sie sie in der App.',
            'open_app' => 'Öffnen Sie die App, um das Angebot zu bewerten.',
            'sent' => ':count Einladung(en) zur Bewertung gesendet.',
        ],
        // « demande de séjour », « demande de visite » : les textes d'une annulation (décision 2026-11-22-annulation-visite-sejour).
        // Le titre d'une carte de demande (décision 2026-12-04-carte-type-abonnement).
        'card_title' => ['stay' => 'Aufenthaltsbuchung', 'visit' => 'Besichtigungsbuchung', 'any' => 'Buchung'],
        'request_lower' => ['stay' => 'Aufenthaltsbuchung', 'visit' => 'Besichtigungsbuchung', 'any' => 'Buchung'],
    ],
    'resource' => [
        'singular' => 'Buchung',
        'plural' => 'Buchungen',
        'offer' => 'Angebot',
        'guest' => 'Gast',
        'type' => 'Typ',
        'check_in' => 'Anreise',
        'check_out' => 'Abreise',
        'guests' => 'Gäste',
        'show_address' => 'Adresse für den Gast sichtbar',
        'message' => 'Nachricht',
        'total' => 'Gesamt',
        'status' => 'Status',
        'acceptance_message' => 'Annahmenachricht',
        'refusal_message' => 'Ablehnungsnachricht',
        'answered_at' => 'Beantwortet am',
        'cancelled_at' => 'Storniert am',
        'cancellation' => 'Stornierung',
        'cancel_message' => 'Grund der Stornierung',
        'created_at' => 'Angefragt am',
    ],
    // Profil : réservations, logements, demandes par logement (décision 2026-11-19-contrat-reservations-logements-profil).
    'profile' => [
        'filter_status' => 'Status',
        // L'ancien « Statut » de « Mes réservations », renommé (décision 2026-11-21-reservations-filtre-statut).
        'filter_booking_type' => 'Aufenthalt oder Besichtigung',
        'filter_period' => 'Zeitraum',
        // D'après les dates seulement (décision 2026-11-21-reservations-periode-dates).
        // Le titre de la liste selon la période (décision 2026-12-11-titres-par-periode).
        'period_count' => ['today' => '{0} Keine Buchungen heute|{1} :count Buchung heute|[2,*] :count Buchungen heute', 'upcoming' => '{0} Keine bevorstehenden Buchungen|{1} :count bevorstehende Buchung|[2,*] :count bevorstehende Buchungen', 'past' => '{0} Keine vergangenen Buchungen|{1} :count vergangene Buchung|[2,*] :count vergangene Buchungen'],
        'period_today' => 'Heute',
        // Le résumé du jour de l'hôte (décision 2026-12-10-vue-aujourd-hui-hote).
        'today' => ['summary' => ':parts', 'arrivals' => '{1} :count Anreise|[2,*] :count Anreisen', 'departures' => '{1} :count Abreise|[2,*] :count Abreisen', 'ongoing' => '{1} :count laufend|[2,*] :count laufend', 'visits' => '{1} :count Besichtigung|[2,*] :count Besichtigungen'],
        'period_upcoming' => 'Bevorstehend',
        'period_past' => 'Vergangen',
        'filter_any' => 'Alle',
        'filter_upcoming' => 'Bevorstehend',
        'filter_pending' => 'Ausstehend',
        'filter_past' => 'Vergangen',
        'filter_city' => 'Stadt',
        'filter_offer' => 'Angebot',
        'requests_all' => 'Buchungen',
        // Le lien de « Mon espace », sous « Hôte » (décision 2026-12-08-mon-espace-demandes-recues).
        'received_link' => 'Erhaltene Buchungen',
        'requests_count' => '{0} Keine Buchungen erhalten|{1} :count Buchung erhalten|[2,*] :count Buchungen erhalten',
        'pending_count' => '{1} :count ausstehende Buchung|[2,*] :count ausstehende Buchungen',
        'unread_count' => '{1} :count ungelesene Nachricht|[2,*] :count ungelesene Nachrichten',
        'show_address' => 'Adresse anzeigen',
        'hide_address' => 'Adresse ausblenden',
        'address_shown' => 'Adresse für den Gast sichtbar.',
        'address_hidden' => 'Adresse für den Gast ausgeblendet.',
        'accept' => 'Annehmen',
        // Le nombre des autres demandes, sans leurs noms (décision 2026-11-22-accepter-nombre-chevauchements).
        // La note de la liste des demandes en conflit ; son libellé, `accept_conflicts` (décision 2026-12-08-conflits-en-cases).
        'accept_overlaps' => 'Die ausgewählten Buchungen werden abgelehnt.',
        'accept_conflicts' => '{1} :count überschneidende Aufenthaltsbuchung für diese Daten|[2,*] :count überschneidende Aufenthaltsbuchungn für diese Daten',
        // L'aide de la liste des autres visites du jour (décision 2026-12-08-visites-a-cocher).
        'accept_visits_help' => 'Die ausgewählten Buchungen werden ebenfalls angenommen.',
        // La note de la liste des autres visites du jour (décision 2026-12-08-visites-meme-jour-note).
        'accept_visits' => '{1} :count weitere Besichtigungsbuchung am selben Tag|[2,*] :count weitere Besichtigungsbuchungn am selben Tag',
        // Les autres visites du même jour (décision 2026-11-22-accepter-autres-visites).
        'accept_same_day_visits' => '{1} :count weitere Besichtigung ist an diesem Tag angefragt.|[2,*] :count weitere Besichtigungen sind an diesem Tag angefragt.',
        'accepted_notice' => ':Request angenommen.',
        'refuse' => 'Ablehnen',
        'accept_title' => 'Buchung annehmen',
        'accept_submit' => 'Buchung annehmen',
        // Le panneau « Accepter » (décision 2026-12-10-accepter-visite-titre).
        'accept_panel' => ['stay' => 'Aufenthalt annehmen', 'visit' => 'Besichtigung annehmen'],
        'refuse_title' => 'Buchung ablehnen',
        'refuse_submit' => 'Buchung ablehnen',
        // Le panneau « Refuser » (décision 2026-12-10-refuser-visite-titre).
        'refuse_panel' => ['stay' => 'Aufenthalt ablehnen', 'visit' => 'Besichtigung ablehnen'],
        'offer_status' => 'Status',
        'filter_booking_status' => 'Buchung',
    ],
    // Le calendrier d'une offre (décision 2026-11-19-contrat-calendrier-offre).
    'calendar' => [
        'title' => 'Kalender',
        'button' => 'Kalender',
        // Le jour dans « Bloquer » et sa confirmation (décision 2026-12-02-calendrier-sans-erreur).
        'day_format' => 'dddd, D. MMMM',
        'block_text' => 'Niemand kann dieses Angebot an diesem Datum mehr buchen.',
        'block_text_refuse' => '{1} Die offene Buchung an diesem Tag wird abgelehnt und ihr Verfasser benachrichtigt.|[2,*] Die :count offenen Buchungen an diesem Tag werden abgelehnt und ihre Verfasser benachrichtigt.',
        'block_submit' => 'Nicht verfügbar machen',
        'block' => ':date als nicht verfügbar markieren',
        'blocked' => 'Tag als nicht verfügbar markiert.',
        'unblock' => ':date wieder verfügbar machen',
        'unblocked' => 'Tag wieder verfügbar.',
        'block_accepted' => 'Ein angenommener Aufenthalt belegt diesen Tag: Er kann nicht als nicht verfügbar markiert werden.',
        'block_past' => 'Dieser Tag ist vergangen.',
        'empty_day' => 'Keine Buchungen an diesem Tag.',
        'offer_tags' => [
            'pending' => '{1} :count ausstehend|[2,*] :count ausstehend',
            'accepted' => '{1} :count angenommen|[2,*] :count angenommen',
        ],
        // Les mêmes mots que les statuts des demandes (décision 2026-12-02-legende-statuts).
        'legend' => [
            'accepted' => 'Angenommen',
            'pending' => 'Ausstehend',
            'conflict' => 'Konflikt',
            'blocked' => 'Nicht verfügbar',
        ],
    ],
    // Les étapes d'une conversation qui ne sont pas un statut (décision 2026-12-09-contrat-sans-notifications).
    // Annulée par l'équipe : dans le fil, où Stay signe déjà, puis en e-mail et SMS (décision 2026-12-26-stay-ne-se-nomme-pas-dans-le-fil).
    'cancelled_by_team' => ['thread' => 'ist storniert', 'alert' => 'wurde vom :app-Team storniert'],
    // Annulée par l'équipe, le compte d'un des deux étant fermé (contrat 2026-12-21-mesures-d-un-signalement).
    'team_cancelled' => [
        'subject' => 'Buchung vom Stay-Team storniert',
        'text' => 'Diese Buchung :cancelled: Das Konto von :name wurde geschlossen. Wir bitten die Unannehmlichkeiten zu entschuldigen.',
    ],
    // Un membre a supprimé son compte (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
    'account_deleted' => [
        'subject' => 'Die Buchung „:offer“ ist storniert',
        'guest' => 'Ihre :request „:offer“ ist storniert: :name hat das eigene Konto gelöscht. Wir bitten die Unannehmlichkeiten zu entschuldigen.',
        'guest_accepted' => 'Zahlen Sie nichts. Ihre :request „:offer“ ist storniert: :name hat das eigene Konto gelöscht. Wir bitten die Unannehmlichkeiten zu entschuldigen. Zahlungen erfolgen zwischen Mitgliedern: :app kann sie nicht erstatten.',
        'host' => 'Die :request von :name für „:offer“ ist storniert: Dieses Mitglied hat das eigene Konto gelöscht. Ihre Termine sind wieder frei.',
    ],
    // Un membre suspendu : l'autre est prévenu, sans un mot sur la suspension (contrat 2026-12-22-suspension-et-reservations).
    'team_unavailable' => [
        'guest' => 'Ihre :request „:offer“ :cancelled: Der Anbieter ist nicht mehr verfügbar. Wir bitten die Unannehmlichkeiten zu entschuldigen.',
        'guest_accepted' => 'Zahlen Sie nichts. Ihre :request „:offer“ :cancelled: Der Anbieter ist nicht mehr verfügbar. Wir bitten die Unannehmlichkeiten zu entschuldigen. Zahlungen erfolgen zwischen Mitgliedern: :app kann sie nicht zurückerstatten.',
        'host' => 'Die :request von :name für „:offer“ :cancelled: Der Gast ist nicht mehr verfügbar. Ihre Termine sind wieder frei.',
    ],
    // L'annonce désactivée par l'équipe (contrat 2026-12-25-reservations-d-une-annonce-desactivee).
    'team_offer_removed' => [
        'guest' => 'Ihre :request „:offer“ :cancelled: Das Inserat ist nicht mehr verfügbar. Wir bitten die Unannehmlichkeiten zu entschuldigen.',
        'guest_accepted' => 'Zahlen Sie nichts. Ihre :request „:offer“ :cancelled: Das Inserat ist nicht mehr verfügbar. Wir bitten die Unannehmlichkeiten zu entschuldigen. Zahlungen erfolgen zwischen Mitgliedern: :app kann sie nicht zurückerstatten.',
    ],
    // Le même fil, lu par le membre dont parle Stay : la raison d'une annulation, ou l'étape.
    'about_you' => [
        'offer_deactivated' => 'Die :request von :name ist storniert: Ihr Inserat ist deaktiviert.',
        'account_suspended' => 'Diese Buchung ist storniert: Ihr Konto war gesperrt.',
        'account_closed' => 'Diese Buchung ist storniert: Ihr Konto wurde geschlossen.',
        'account_deleted' => 'Diese Buchung ist storniert: Sie haben Ihr Konto gelöscht.',
        'team_unreachable' => 'Wir haben :name mitgeteilt, dass Sie in der App nicht mehr erreichbar waren. Diese Buchung ist nicht storniert.',
        'team_reachable' => 'Wir haben :name mitgeteilt, dass Sie in der App wieder erreichbar sind. Die Buchung läuft normal weiter.',
    ],
    'team_unreachable' => [
        'subject' => 'Zu Ihrer Buchung „:offer“',
        'guest' => ':name ist in der App nicht mehr erreichbar. Ihre Buchung „:offer“ ist nicht storniert. Die Telefonnummer steht auf der Seite der Buchung.',
        'host' => ':name ist in der App nicht mehr erreichbar. Die Buchung für „:offer“ ist nicht storniert. Die Telefonnummer steht auf der Seite der Buchung.',
    ],
    'team_reachable' => ':name ist in der App wieder erreichbar. Die Buchung „:offer“ läuft normal weiter.',
    // Un séjour qui n'a pas eu lieu, sa contestation et la décision de l'équipe (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
    'no_stay' => [
        // Sur la page, en rouge avant les blocs : à celui qui est mis en cause, puis à celui qui l'a dit.
        'told' => [
            'other' => ['guest_absent' => 'Der Anbieter sagt, dass Sie nicht gekommen sind', 'no_access' => 'Der Gast sagt, dass er nicht übernachten konnte'],
            'mine' => ['guest_absent' => 'Sie haben angegeben, dass der Gast nicht gekommen ist', 'no_access' => 'Sie haben angegeben, dass Sie nicht übernachten konnten'],
        ],
        'buttons' => [
            'host' => 'Der Gast ist nicht gekommen',
            'guest' => 'Ich konnte nicht übernachten',
        ],
        'message_placeholder' => 'Erklären Sie, was passiert ist…',
        'warning' => 'Sie können das nicht rückgängig machen. Die restlichen Nächte werden frei, eine Bewertung ist nicht möglich, und das andere Mitglied kann beim :app-Team widersprechen.',
        'report_hint' => 'Wenn die Unterkunft nicht dem Inserat entspricht, können Sie das Inserat auch melden.',
        'done' => 'Gespeichert. Das andere Mitglied wurde benachrichtigt.',
        'not_declarable' => 'Das ist nur vom Tag der Ankunft bis zwei Tage danach möglich, spätestens am Tag der Abreise.',
        'contest' => 'Widersprechen',
        'contest_placeholder' => 'Erklären Sie, warum das nicht stimmt…',
        'contest_note' => 'Das :app-Team liest Ihre Nachricht und entscheidet. Bis dahin ändert sich nichts. Sie können nur einmal widersprechen.',
        'contest_done' => 'Widerspruch gesendet. Das Team antwortet Ihnen.',
        'not_contestable' => 'Dieser Buchung kann nicht oder nicht mehr widersprochen werden.',
        'already_decided' => 'Über diesen Widerspruch wurde bereits entschieden.',
        'rebooked' => 'Nächte dieses Aufenthalts wurden neu gebucht: Er kann nach seinem geplanten Ende am :date wiederhergestellt werden.',
        'steps' => [
            'guest_absent' => 'Der Gast ist nicht gekommen',
            'no_access' => 'Der Gast konnte nicht übernachten',
            'no_stay_contested' => 'Widerspruch gesendet',
            'no_stay_confirmed' => 'Abwesenheit bestätigt',
            'no_stay_restored' => 'Buchung wiederhergestellt',
        ],
        'states' => [
            'contestable' => 'Wenn das nicht stimmt, widersprechen Sie bis zum :date. Ohne Widerspruch kann diese Abwesenheit gezählt und anderen Mitgliedern gezeigt werden.',
            'contested' => 'Widerspruch eingelegt: Das :app-Team prüft.',
            'confirmed' => 'Vom :app-Team bestätigt.',
        ],
        'contested' => [
            'subject' => 'Aufenthalt in „:offer“: Widerspruch',
            'text' => ':name widerspricht Ihrer Angabe zum Aufenthalt in „:offer“. Das :app-Team prüft. Sie können in der Unterhaltung der Buchung antworten.',
        ],
        'decided' => [
            'subject' => 'Aufenthalt in „:offer“: Entscheidung des Teams',
            'confirmed' => 'Das :app-Team bestätigt, dass der Aufenthalt in „:offer“ nicht stattgefunden hat. Die Buchung bleibt storniert, ohne Bewertung. Diese Abwesenheit kann gezählt und anderen Mitgliedern gezeigt werden. Diese Entscheidung ist endgültig.',
            'restored' => 'Das :app-Team hat die Buchung des Aufenthalts in „:offer“ wiederhergestellt: Sie ist wieder angenommen. Diese Entscheidung ist endgültig.',
            'restored_over' => 'Das :app-Team hat den Aufenthalt in „:offer“ wiederhergestellt: Er ist beendet, Bewertungen sind bis zum :deadline möglich. Diese Entscheidung ist endgültig.',
        ],
        'decisions' => [
            'confirmed' => 'Bestätigt: Der Aufenthalt hat nicht stattgefunden',
            'restored' => 'Wiederhergestellt',
        ],
        'admin' => [
            'section' => 'Widersprochener Aufenthalt',
            'contested_at' => 'Widersprochen am',
            'contested_by' => 'Widersprochen von',
            'message' => 'Nachricht des Widerspruchs',
            'decision' => 'Entscheidung',
            'pending' => 'Offen',
            'decided' => 'Erledigt',
            'decided_at' => 'Entschieden am',
            'decided_by' => 'Entschieden von',
            'note' => 'Nachricht des Teams',
            'filter' => 'Widersprüche',
            'badge' => 'Offene Widersprüche',
            'confirm' => 'Bestätigen',
            'restore' => 'Wiederherstellen',
            'confirm_help' => 'Der Aufenthalt hat nicht stattgefunden: Die Buchung bleibt storniert. Beide Mitglieder werden benachrichtigt. Sie kann zu den Abwesenheiten zählen, die andere Mitglieder lesen. Das ist endgültig.',
            'restore_help' => 'Die Buchung ist wieder angenommen, oder beendet, wenn ihr Ende vorbei ist, und beide Mitglieder können bewerten. Sie werden benachrichtigt. Das ist endgültig.',
            'note_help' => 'Optional, wird an beide Mitglieder gesendet.',
            'done' => 'Entscheidung gespeichert. Beide Mitglieder wurden benachrichtigt.',
        ],
    ],
    // Une visite qui n'a pas eu lieu : seulement ce qui diffère de `no_stay` (décision 2026-12-26-visite-qui-n-a-pas-eu-lieu).
    'no_visit' => [
        'told' => ['other' => ['no_access' => 'Der Gast sagt, dass er nicht besichtigen konnte'], 'mine' => ['no_access' => 'Sie haben angegeben, dass Sie nicht besichtigen konnten']],
        'buttons' => ['guest' => 'Ich konnte nicht besichtigen'],
        'warning' => 'Sie können das nicht rückgängig machen. Die Besichtigung wird storniert, und das andere Mitglied kann beim :app-Team widersprechen.',
        'report_hint' => 'Wenn das Objekt nicht dem Inserat entspricht, können Sie das Inserat auch melden.',
        'not_declarable' => 'Das ist nur vom Tag der Besichtigung bis zwei Tage danach möglich.',
        'steps' => [
            'no_access' => 'Der Gast konnte nicht besichtigen',
        ],
        'contested' => [
            'subject' => 'Besichtigung von „:offer“: Widerspruch',
            'text' => ':name widerspricht Ihrer Angabe zur Besichtigung von „:offer“. Das :app-Team prüft. Sie können in der Unterhaltung der Buchung antworten.',
        ],
        'decided' => [
            'subject' => 'Besichtigung von „:offer“: Entscheidung des Teams',
            'confirmed' => 'Das :app-Team bestätigt, dass die Besichtigung von „:offer“ nicht stattgefunden hat. Die Buchung bleibt storniert. Diese Abwesenheit kann gezählt und anderen Mitgliedern gezeigt werden. Diese Entscheidung ist endgültig.',
            'restored' => 'Das :app-Team hat die Besichtigung von „:offer“ wiederhergestellt: Sie ist wieder angenommen. Diese Entscheidung ist endgültig.',
            'restored_over' => 'Das :app-Team hat die Besichtigung von „:offer“ wiederhergestellt: Sie ist beendet. Diese Entscheidung ist endgültig.',
        ],
        'decisions' => ['confirmed' => 'Bestätigt: Die Besichtigung hat nicht stattgefunden'],
        'admin' => [
            'section' => 'Widersprochene Besichtigung',
            'confirm_help' => 'Die Besichtigung hat nicht stattgefunden: Die Buchung bleibt storniert. Beide Mitglieder werden benachrichtigt. Sie kann zu den Abwesenheiten zählen, die andere Mitglieder lesen. Das ist endgültig.',
            'restore_help' => 'Die Besichtigung ist wieder angenommen, oder beendet, wenn ihr Tag vorbei ist. Beide Mitglieder werden benachrichtigt. Das ist endgültig.',
        ],
    ],
    // Les absences établies d'un membre, lues par l'autre avant de réserver ou de répondre (contrat 2026-12-26-absences-visibles).
    'missed' => [
        'block' => 'Abwesenheiten',
        'host' => ['stay' => 'Dieser Anbieter hat :count Aufenthalte nicht eingehalten.', 'visit' => 'Dieser Anbieter war bei :count Besichtigungen nicht da.'],
        'guest' => ['stay' => 'Dieser Gast hat :count Aufenthalte nicht eingehalten.', 'visit' => 'Dieser Gast war bei :count Besichtigungen nicht da.'],
        'profile' => ['stay' => 'Nicht eingehaltene Aufenthalte', 'visit' => 'Bei Besichtigungen nicht da'],
    ],
    'other_offers' => 'Andere Inserate ansehen',
    // La consigne de paiement, au client.
    'payment' => ['label' => 'Zahlung', 'guest' => 'Zahlen Sie nichts, bevor Sie vor Ort sind.', 'form' => 'Zahlen Sie nichts, bevor Sie vor Ort sind. Jede Zahlung zwischen Mitgliedern erfolgt auf Ihr eigenes Risiko und verpflichtet :app nicht.', 'host' => 'Verlangen Sie keine Zahlung vor der Ankunft. Jede Zahlung zwischen Mitgliedern erfolgt auf Ihr eigenes Risiko und verpflichtet :app nicht.'],
    'conversation_step' => [
        'team_unreachable' => 'Nachricht vom Team',
        'team_reachable' => 'Nachricht vom Team',
        'reminder' => 'Morgen ist es so weit',
        'team_cancelled' => 'Vom Team storniert',
        'account_deleted' => 'Storniert: Konto gelöscht',
    ],
    // Une demande sans conversation, sur sa page (décision 2026-12-08-conversations-nettoyage).
    'summary' => [
        'subtitle' => 'Keine Nachrichten in dieser Buchung.',
    ],
    // La page d'une demande (décision 2026-12-07-page-demande).
    // Le reçu d'une réservation (décision 2026-12-10-calendrier-et-recu).
    'receipt' => [
        'title' => 'Buchungsbeleg',
        'reference' => 'Buchung Nr. :reference',
        'issued' => 'ausgestellt am :date',
        'when' => 'Daten',
        'status' => 'Status',
        'guests' => 'Gäste',
        'print' => 'Drucken',
    ],
    'space' => [
        // La référence de la réservation (décision 2026-12-12-reference-page-et-mails).
        'reference' => 'Referenz',
        'discussion' => 'Unterhaltung',
        'dates' => 'Daten',
        'price' => 'Preis',
        'host' => 'Anbieter',
        'view_offer' => 'Angebot ansehen',
        'open' => 'Buchung ansehen',
        // L'avis de l'autre partie sur la page d'une demande (décision 2026-12-08-avis-de-l-autre-partie).
        'arrival' => 'Anreise',
        // Le calendrier et le reçu (décision 2026-12-10-calendrier-et-recu).
        'add_to_calendar' => 'Zum Kalender hinzufügen',
        'receipt' => 'Beleg',
        'member_review' => 'Bewertung des Gastes',
        'host_review' => 'Bewertung des Anbieters',
        // Celui de l'autre, à l'aveugle (décision 2026-12-08-avis-a-l-aveugle).
        'review_hidden' => 'Bereits abgegeben: sie erscheint, sobald Sie Ihre abgegeben haben.',
        'review_hidden_until' => 'Bereits abgegeben: sie erscheint nach dem :date.',
    ],
];
