<?php

// Maßnahmen gegen ein Mitglied und ihre Verläufe (Vertrag 2026-12-21-mesures-d-un-signalement).
return [
    // « Concerne » de Messages (décision 2026-12-25-filtre-messages-equipe).
    'about' => ':app-Team',
    'kinds' => [
        'warning' => 'Verwarnung',
        'offer_deactivated' => 'Inserat deaktiviert',
        'offer_deleted' => 'Inserat gelöscht',
        'review_removed' => 'Bewertung entfernt',
        'reply_removed' => 'Antwort entfernt',
        'suspended' => 'Konto gesperrt',
        'closed' => 'Konto geschlossen',
    ],
    'status' => [
        'offer_deactivated' => 'Deaktiviert',
        'offer_deactivated_ended' => 'Reaktiviert',
        'offer_deleted' => 'Gelöscht',
        'offer_deleted_ended' => 'Wiederhergestellt',
        'review_removed' => 'Entfernt',
        'review_removed_ended' => 'Wiederhergestellt',
        'reply_removed' => 'Entfernt',
        'reply_removed_ended' => 'Wiederhergestellt',
        'suspended' => 'Gesperrt',
        'suspended_ended' => 'Reaktiviert',
        'closed' => 'Geschlossen',
        'closed_ended' => 'Wiederhergestellt',
    ],
    'rules' => [
        'behavior' => 'Auf Stay wird jedes Mitglied respektvoll behandelt: keine Beleidigungen, Drohungen, Belästigung oder Diskriminierung.',
        'fraud' => 'Auf Stay wird nie eine Zahlung, Anzahlung oder ein Dokument über das Vereinbarte hinaus verlangt, noch eine Zahlung, bevor man vor Ort ist, noch die App verlassen, um ihre Regeln zu umgehen.',
        'inappropriate' => 'Fotos, Texte und Nachrichten auf Stay müssen anständig und respektvoll bleiben, ohne schockierende, gewalttätige oder illegale Inhalte.',
        'false_info' => 'Ein Inserat muss wahr sein: Preis, Adresse, Merkmale und Fotos müssen dem Angebot entsprechen.',
        'other' => 'Jedes Mitglied verpflichtet sich, die Nutzungsregeln von Stay einzuhalten.',
    ],
    'issued' => [
        // De l'équipe d'elle-même, sans signalement (contrat 2026-12-21-mesures-sans-signalement).
        'warning_direct' => "Ihr Konto verstößt gegen unsere Regeln: „:reason“.\n\n:rule\n\nWenn sich dies wiederholt, kann Ihr Konto gesperrt oder geschlossen werden.",
        'offer_deactivated_direct' => "Ihr Inserat „:title“ verstößt gegen unsere Regeln: „:reason“.\n\n:rule\n\nEs ist deaktiviert: Es ist nicht mehr sichtbar und nicht buchbar. Sie können es bearbeiten; nur das Team kann es wieder online stellen. Antworten Sie hier, sobald es korrigiert ist, oder um sich zu erklären.",
        // Supprimée par l'équipe, sans règle citée (contrat 2026-12-24-annonce-supprimee-ou-restauree-par-l-equipe).
        'offer_deleted_without_report' => "Ihr Inserat „:title“ wurde gelöscht. Es ist nicht mehr sichtbar und nicht buchbar.\n\nBei Fragen antworten Sie hier.",
        'suspended_direct' => "Ihr Konto wurde wegen eines Verstoßes gegen unsere Regeln gesperrt: „:reason“.\n\n:rule\n\nWährend der Sperre sind Ihr Profil und Ihre Inserate nicht mehr sichtbar.",
        'closed_direct' => "Das Stay-Team hat Ihr Konto wegen eines Verstoßes gegen unsere Regeln geschlossen: „:reason“.\n\n:rule\n\nIhre Inserate sind nicht mehr online und Ihre bevorstehenden Buchungen wurden storniert. Sie können sich nicht mehr anmelden und kein neues Konto erstellen.\n\nWenn Sie glauben, dass es sich um einen Irrtum handelt, schreiben Sie uns innerhalb von 30 Tagen an :contact.",
        'warning' => "Ihr Konto wurde gemeldet und verstößt gegen unsere Regeln: „:reason“.\n\n:rule\n\nWenn sich dies wiederholt, kann Ihr Konto gesperrt oder geschlossen werden.",
        // Depuis le signalement d'une annonce : laquelle.
        'warning_offer' => "Ihr Inserat „:title“ wurde gemeldet und verstößt gegen unsere Regeln: „:reason“.\n\n:rule\n\nEs bleibt online: Bitte korrigieren Sie es. Bei Wiederholung kann es deaktiviert werden. Antworten Sie hier, sobald es korrigiert ist, oder um sich zu erklären.",
        'offer_deactivated' => "Ihr Inserat „:title“ wurde gemeldet und verstößt gegen unsere Regeln: „:reason“.\n\n:rule\n\nEs ist deaktiviert: Es ist nicht mehr sichtbar und nicht buchbar. Sie können es bearbeiten; nur das Team kann es wieder online stellen. Antworten Sie hier, sobald es korrigiert ist, oder um sich zu erklären.",
        'suspended' => "Ihr Konto wurde wegen eines Verstoßes gegen unsere Regeln gesperrt: „:reason“.\n\n:rule\n\nWährend der Sperre sind Ihr Profil und Ihre Inserate nicht mehr sichtbar.",
        'suspended_without_report' => "Ihr Konto wurde wegen eines Verstoßes gegen unsere Regeln gesperrt.\n\nWährend der Sperre sind Ihr Profil und Ihre Inserate nicht mehr sichtbar.",
        'closed' => "Nach Prüfung einer Meldung hat das Stay-Team Ihr Konto wegen eines Verstoßes gegen unsere Regeln geschlossen: „:reason“.\n\n:rule\n\nIhre Inserate sind nicht mehr online und Ihre bevorstehenden Buchungen wurden storniert. Sie können sich nicht mehr anmelden und kein neues Konto erstellen.\n\nWenn Sie glauben, dass es sich um einen Irrtum handelt, schreiben Sie uns innerhalb von 30 Tagen an :contact.",
        'closed_without_report' => "Das Stay-Team hat Ihr Konto wegen eines Verstoßes gegen unsere Regeln geschlossen.\n\nIhre Inserate sind nicht mehr online und Ihre bevorstehenden Buchungen wurden storniert. Sie können sich nicht mehr anmelden und kein neues Konto erstellen.\n\nWenn Sie glauben, dass es sich um einen Irrtum handelt, schreiben Sie uns innerhalb von 30 Tagen an :contact.",
    ],
    // À la fin du message d'une annonce désactivée qui est dans un pack (décision 2026-12-22-statut-sans-effet-sur-les-packs).
    'pack_kept' => 'Es behält seinen Platz in Ihrem Paket; Sie können es daraus entfernen, um ein anderes Inserat hinzuzufügen.',
    // À la fin du message d'une annonce désactivée qui a des réservations (contrat 2026-12-25-reservations-d-une-annonce-desactivee).
    'offer_bookings' => [
        'kept' => 'Seine laufenden Buchungen bleiben bestehen.',
        'cancelled' => '{1} Seine noch nicht begonnene Buchung ist storniert, der Gast ist benachrichtigt.|[2,*] Seine :count noch nicht begonnenen Buchungen sind storniert, die Gäste sind benachrichtigt.',
        'started' => '{1} Eine Buchung, die begonnen hat oder für heute geplant ist, bleibt bestehen.|[2,*] :count Buchungen, die begonnen haben oder für heute geplant sind, bleiben bestehen.',
    ],
    // À la fin du message d'une annonce supprimée qui était mise en avant.
    'promotion_lost' => 'Seine Hervorhebung, bezahlt bis :date, ist verloren.',
    'promotion_lost_paused' => 'Seine Hervorhebung, pausiert während der Sperrung Ihres Kontos, ist verloren.',
    'ended' => [
        'review_removed' => ['label' => 'Bewertung wiederhergestellt', 'text' => 'Ihre Bewertung zu :about zählt wieder, so wie Sie sie geschrieben haben.'],
        'reply_removed' => ['label' => 'Antwort wiederhergestellt', 'text' => 'Ihre Antwort auf die Bewertung zu :about ist wieder sichtbar, so wie Sie sie geschrieben haben.'],
        'offer_deactivated' => ['label' => 'Inserat reaktiviert', 'published' => 'Ihr Inserat „:title“ ist wieder online.', 'draft' => 'Ihr Inserat „:title“ wurde reaktiviert. Es ist ein Entwurf: Prüfen Sie es und veröffentlichen Sie es dann.', 'archived' => 'Ihr Inserat „:title“ wurde reaktiviert. Es ist archiviert, wie zuvor.'],
        // Restaurée par l'équipe : son nouveau statut.
        'offer_deleted' => ['label' => 'Inserat wiederhergestellt', 'draft' => 'Ihr Inserat „:title“ wurde wiederhergestellt. Es ist ein Entwurf: Prüfen Sie es und veröffentlichen Sie es dann.', 'archived' => 'Ihr Inserat „:title“ wurde wiederhergestellt. Es ist archiviert.', 'deactivated' => 'Ihr Inserat „:title“ wurde wiederhergestellt. Es bleibt vom Team deaktiviert.'],
        'suspended' => ['label' => 'Konto reaktiviert', 'text' => 'Ihr Konto ist wieder aktiv. Bitte halten Sie sich an die Regeln von Stay.', 'text_packs' => 'Ihr Konto ist wieder aktiv. :packs Bitte halten Sie sich an die Regeln von Stay.', 'packs' => '{1} Ihr Paket läuft dort weiter, wo es angehalten wurde.|[2,*] Ihre Pakete laufen dort weiter, wo sie angehalten wurden.'],
        'closed' => ['label' => 'Konto vom Team wiederhergestellt', 'text' => 'Ihr Konto wurde wiederhergestellt.', 'alert' => 'Ihr Konto wurde vom Stay-Team wiederhergestellt.'],
    ],
    'suspended' => [
        'subject' => 'Ihr Stay-Konto ist gesperrt',
        'alert' => 'Ihr Stay-Konto ist gesperrt, während das Team einen Verstoß gegen unsere Regeln prüft. Bei Fragen schreiben Sie uns an :contact.',
        // Ce que deviennent ses réservations (contrat 2026-12-22-suspension-et-packs).
        'cancelled' => 'Ihre noch nicht begonnenen Buchungen werden storniert.',
        'kept' => 'Ein bereits begonnener Aufenthalt läuft weiter: Das andere Mitglied hat Ihre Telefonnummer.',
        'kept_visits' => '{1} Ihre heutige Besichtigung findet statt: Das andere Mitglied hat Ihre Telefonnummer.|[2,*] Ihre heutigen Besichtigungen finden statt: Die anderen Mitglieder haben Ihre Telefonnummer.',
    ],
    'closed' => [
        'subject' => 'Ihr Stay-Konto wurde geschlossen',
    ],
    'subjects' => [
        'warning' => 'Verwarnung vom Stay-Team',
        'warning_offer' => 'Verwarnung zu Ihrem Inserat „:title“',
        'offer_deactivated' => 'Ihr Inserat „:title“ wurde deaktiviert',
        'offer_deleted' => 'Ihr Inserat „:title“ wurde gelöscht',
        'suspended' => 'Ihr Stay-Konto ist gesperrt',
        'closed' => 'Ihr Stay-Konto wurde geschlossen',
    ],
    'thread' => [
        'team_message' => 'Nachricht vom Team',
        'message' => 'Nachricht',
        'write' => 'Schreiben',
        'write_title' => 'An das Team schreiben',
        'placeholder' => 'Eine Erklärung, eine Korrektur…',
        'send' => 'Senden',
        'sent' => 'Nachricht an das Team gesendet.',
        'list' => 'Gemeldetes Mitglied',
        'reply_help' => 'An das gemeldete Mitglied gesendet, unterzeichnet mit „Stay“. Sagen Sie nie, wer es gemeldet hat.',
    ],
    'notify' => [
        'greeting' => 'Hallo :name,',
        'see_messages' => 'Die Details finden Sie in der App unter Nachrichten.',
        'open_app' => 'Sie finden sie in der App unter Nachrichten.',
        'salutation' => 'Ihr :app-Team',
        'sms' => ':app — :subject: :text',
    ],
    // La fiche d'un membre au back-office.
    'admin' => [
        'rule' => 'Verletzte Regel',
        'rule_help' => 'Wird dem Mitglied in seinem Verlauf in Erinnerung gerufen.',
        'rule_optional_help' => 'Optional: wird dem Mitglied in seinem Verlauf in Erinnerung gerufen; ohne sie „wegen eines Verstoßes gegen unsere Regeln“.',
        'warn' => 'Verwarnen',
        'warned' => 'Verwarnung gesendet.',
        'deactivate' => 'Deaktivieren',
        'deactivated' => 'Inserat deaktiviert.',
        'bookings' => 'Seine Buchungen',
        'bookings_keep' => 'Behalten',
        'bookings_cancel' => 'Noch nicht begonnene stornieren',
        'bookings_cancel_help' => 'Bei Betrug oder einer gefährlichen Unterkunft. Die Gäste werden benachrichtigt; eine stornierte Buchung kommt nicht zurück.',
        'bookings_accepted' => ':count angenommen, noch nicht begonnen',
        'bookings_pending' => ':count ausstehend',
        'bookings_started' => '{1} :count Buchung, die begonnen hat oder für heute geplant ist, bleibt bestehen.|[2,*] :count Buchungen, die begonnen haben oder für heute geplant sind, bleiben bestehen.',
        // La fenêtre « Réactiver » : le statut qu'elle retrouve.
        'reactivate_as' => [
            'published' => 'Es wird wieder veröffentlicht, und der Inserent wird benachrichtigt.',
            'draft' => 'Es wird wieder zum Entwurf: Der Inserent wird benachrichtigt und kann es veröffentlichen.',
            'archived' => 'Es wird wieder archiviert, wie vor der Deaktivierung, und der Inserent wird benachrichtigt.',
        ],
        'cancel_bookings' => 'Seine Buchungen stornieren',
        // Fermer la confirmation : « Annuler » se confondrait avec l'annulation elle-même.
        'cancel_bookings_back' => 'Zurück',
        'cancel_bookings_confirm' => 'Noch nicht begonnene Buchungen werden storniert und die Gäste benachrichtigt. Eine stornierte Buchung kommt nicht zurück.',
        'bookings_cancelled' => '{0} Keine Buchung zu stornieren.|{1} Eine Buchung storniert.|[2,*] :count Buchungen storniert.',
        'tab' => 'Maßnahmen',
        'warnings' => 'Verwarnungen',
        'closed_at' => 'Vom Team geschlossen am',
    ],
    // Le fil d'un avis retiré (contrat 2026-12-25-moderation-et-delai-des-avis) ; `:about` : « Studio meublé », ou le client noté.
    'review' => [
        'subject' => 'Ihre Bewertung zu :about wurde entfernt',
        // L'e-mail et le SMS, sous leur sujet.
        'alert' => "Grund: :reason.\n\n:rule\n\nSie ist nicht mehr sichtbar und zählt nicht mehr in den Noten. Für diesen Aufenthalt können Sie keine weitere abgeben.\n\nWenn Sie glauben, dass es sich um einen Fehler handelt, antworten Sie uns in der App unter Nachrichten.",
        'removed' => "Ihre Bewertung zu :about wurde entfernt: „:reason“.\n\n:rule\n\nSie ist nicht mehr sichtbar und zählt nicht mehr in den Noten. Für diesen Aufenthalt können Sie keine weitere abgeben.",
        'note' => 'Nachricht des Teams: :note',
        'contest' => 'Wenn Sie glauben, dass es sich um einen Fehler handelt, antworten Sie hier.',
        'rules' => [
            'behavior' => 'Eine Bewertung bleibt respektvoll: keine Beleidigungen, Drohungen oder Diskriminierung.',
            'fraud' => 'Eine Bewertung dient nicht dazu, zu täuschen oder Geld oder einen Vorteil zu erlangen.',
            'inappropriate' => 'Eine Bewertung enthält nichts Schockierendes oder Illegales und keine privaten Informationen über andere.',
            'false_info' => 'Eine Bewertung beschreibt Ihre eigene Erfahrung, ohne erfundene Tatsachen.',
            'other' => 'Jedes Mitglied verpflichtet sich, die Nutzungsregeln von Stay einzuhalten.',
        ],
    ],
    // Le fil d'une réponse à un avis, retirée (contrat 2026-12-29-repondre-publiquement-a-un-avis) ; `:about` : « Studio meublé ».
    'reply' => [
        'subject' => 'Ihre Antwort auf die Bewertung zu :about wurde entfernt',
        'alert' => "Grund: :reason.\n\n:rule\n\nSie ist unter der Bewertung nicht mehr sichtbar. Für diese Bewertung können Sie keine weitere veröffentlichen.\n\nWenn Sie glauben, dass es sich um einen Fehler handelt, antworten Sie uns in der App unter Nachrichten.",
        'removed' => "Ihre Antwort auf die Bewertung zu :about wurde entfernt: „:reason“.\n\n:rule\n\nSie ist unter der Bewertung nicht mehr sichtbar. Für diese Bewertung können Sie keine weitere veröffentlichen.",
        'note' => 'Nachricht des Teams: :note',
        'contest' => 'Wenn Sie glauben, dass es sich um einen Fehler handelt, antworten Sie hier.',
        'rules' => [
            'behavior' => 'Eine Antwort bleibt respektvoll: keine Beleidigungen, Drohungen oder Diskriminierung.',
            'fraud' => 'Eine Antwort dient nicht dazu, zu täuschen oder Geld oder einen Vorteil zu erlangen.',
            'inappropriate' => 'Eine Antwort enthält nichts Schockierendes oder Illegales und keine privaten Informationen über den Gast.',
            'false_info' => 'Eine Antwort schildert die Tatsachen, wie sie waren, ohne etwas zu erfinden.',
            'other' => 'Jedes Mitglied verpflichtet sich, die Nutzungsregeln von Stay einzuhalten.',
        ],
    ],
    'confirm_deletion' => 'Das Konto wird geschlossen und seine bevorstehenden Buchungen storniert.',
    'deactivated_offers' => 'Vom Team deaktivierte Inserate',
    'deleted_offers' => 'Vom Team gelöschte Inserate',
    'removed_reviews' => 'Vom Team entfernte Bewertungen',
    'removed_replies' => 'Vom Team entfernte Antworten auf Bewertungen',
    // Hors séjours rétablis par l'équipe (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
    'no_shows' => 'Aufenthalte und Besichtigungen, zu denen er nicht gekommen ist',
    'no_accesses' => 'Gäste, die bei ihm nicht übernachten oder besichtigen konnten',
    'no_stay_count' => ['stays' => 'Aufenthalte: :total (Mitgliedern gezeigt: :shown)', 'visits' => 'Besichtigungen: :total (Mitgliedern gezeigt: :shown)', 'nothing' => 'nichts'],
    'reactivate' => 'Reaktivieren',
    'reactivated' => 'Inserat reaktiviert.',
    'identifier_blocked' => 'Diese Kennung kann nicht verwendet werden. Bei Fragen schreiben Sie uns an :contact.',
    'closed_login' => 'Dieses Konto wurde vom Team geschlossen. Bei Fragen schreiben Sie uns an :contact.',
];
