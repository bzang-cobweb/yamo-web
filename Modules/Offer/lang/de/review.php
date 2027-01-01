<?php

// Reviews on offers (decision 2026-11-19-contrat-avis-offres).
return [
    'rating' => 'Bewertung',
    'comment' => 'Kommentar',
    'comment_placeholder' => 'Erzählen Sie anderen von Ihren Erfahrungen',
    'create_title' => 'Bewertung schreiben',
    'edit_title' => 'Ihre Bewertung bearbeiten',
    'save' => 'Bewertung veröffentlichen',
    'saved' => 'Danke, Ihre Bewertung ist veröffentlicht.',
    // Pas encore public : l'autre n'a pas donné le sien.
    'saved_pending' => 'Bewertung gespeichert. Sie wird nach der Bewertung der anderen Person öffentlich, oder nach dem :date.',
    'delete' => 'Löschen',
    // Son formulaire (décision 2027-01-01-supprimer-avis-formulaire).
    'delete_form' => [
        'title' => 'Ihre Bewertung löschen',
        'again' => 'Ihre Bewertung wird gelöscht. Sie können bis zum :date eine neue schreiben.',
        'last' => 'Ihre Bewertung wird gelöscht. Die Frist ist abgelaufen: Sie können für diesen Aufenthalt keine neue mehr schreiben.',
    ],
    'deleted' => 'Ihre Bewertung ist gelöscht.',
    // Pas encore de séjour ou de visite terminé (décision 2026-11-22-avis-apres-demande-terminee).
    'not_completed' => 'Sie können dieses Angebot nach einem abgeschlossenen Aufenthalt bewerten.',
    // Décision 2026-12-06-vente-arbitrages-audit.
    'not_for_sale' => 'Angebote zum Verkauf können nicht bewertet werden.',
    // Décision 2026-12-02-avis-modifiable-14-jours.
    'edit_expired' => 'Die Frist für Ihre Bewertung ist abgelaufen.',
    // Retiré par l'équipe (contrat 2026-12-25-moderation-et-delai-des-avis).
    'removed' => 'Ihre Bewertung wurde vom Team entfernt: Für diesen Aufenthalt können Sie keine weitere abgeben.',
    'removed_by_team' => 'Vom Stay-Team entfernt',
    'view_booking' => 'Buchung ansehen',
    // Le bouton de la fiche vers tous les avis (décision 2026-12-29-voir-l-avis).
    'see_all' => '{1} Bewertung ansehen|[2,*] Alle :count Bewertungen ansehen',
    // Les deux donnés (décision 2026-12-08-avis-figes-une-fois-les-deux-donnes).
    'locked' => 'Beide Bewertungen sind abgegeben: sie können nicht mehr geändert werden.',
    // La réponse publique de l'annonceur (contrat 2026-12-29-repondre-publiquement-a-un-avis).
    'reply' => [
        'write' => 'Antworten',
        'edit' => 'Meine Antwort ändern',
        'mine' => 'Ihre Antwort',
        'placeholder' => 'Bedanken Sie sich, erklären Sie…',
        'help' => 'Öffentlich: Alle können sie unter der Bewertung lesen.',
        'publish' => 'Antwort veröffentlichen',
        'save' => 'Speichern',
        'published' => 'Ihre Antwort ist veröffentlicht.',
        'saved' => 'Ihre Antwort ist geändert.',
        'delete' => 'Löschen',
        'delete_form' => ['title' => 'Ihre Antwort löschen', 'again' => 'Ihre Antwort wird gelöscht. Sie können eine neue veröffentlichen.'],
        'deleted' => 'Ihre Antwort ist gelöscht.',
        'removed' => 'Ihre Antwort wurde vom Team entfernt: Sie können keine weitere veröffentlichen.',
        'removed_by_team' => 'Vom Stay-Team entfernt',
        // Au client, par e-mail.
        'notify' => ['subject' => ':author hat auf Ihre Bewertung zu „:offer“ geantwortet', 'body' => ':author hat auf Ihre Bewertung zu „:offer“ (:period) geantwortet. Die Antwort steht öffentlich unter Ihrer Bewertung.'],
    ],
    'resource' => [
        // Un avis signalé (contrat 2027-01-01-signaler-un-avis).
        'reports' => 'Zu bearbeitende Meldungen',
        'reports_count' => '{1} :count Meldung|[2,*] :count Meldungen',
        'singular' => 'Bewertung',
        'plural' => 'Bewertungen',
        'offer' => 'Angebot',
        'author' => 'Verfasser',
        'rating' => 'Bewertung',
        'comment' => 'Kommentar',
        'created_at' => 'Datum',
        // La page « Avis » et le retrait (contrat 2026-12-25-moderation-et-delai-des-avis).
        'clients' => 'Von Gästen',
        'owners' => 'Von Anbietern',
        'subject_offer' => 'Inserat',
        'subject_guest' => 'Bewerteter Gast',
        'state' => 'Status',
        'pending' => 'Noch nicht öffentlich',
        'public' => 'Öffentlich',
        'removed' => 'Entfernt',
        'country' => 'Land',
        'from' => 'Von',
        'until' => 'Bis',
        'booking' => 'Buchung',
        'other' => 'Die andere Bewertung zu diesem Aufenthalt',
        'none' => 'Nicht abgegeben',
        'of_guest' => 'Bewertung des Gastes',
        'of_owner' => 'Bewertung des Anbieters',
        'remove' => 'Entfernen',
        'remove_help' => 'Für eine beleidigende oder falsche Bewertung oder eine, die private Informationen preisgibt; nie, weil sie negativ ist. Sie wird nicht mehr angezeigt und zählt nicht mehr in den Noten. Der Verfasser wird informiert und kann keine weitere abgeben.',
        'reason' => 'Grund',
        'reason_help' => 'Wird dem Verfasser mit der Regel mitgeteilt.',
        'note' => 'Nachricht an den Verfasser',
        'note_help' => 'Optional, wird in seiner Unterhaltung ergänzt. Sagen Sie nie, wer sich beschwert hat.',
        'removed_done' => 'Bewertung entfernt.',
        'restore' => 'Wiederherstellen',
        'restore_help' => 'Bewertung und Note kehren unverändert zurück, und der Verfasser wird informiert.',
        'restored_done' => 'Bewertung wiederhergestellt.',
        'removed_at' => 'Entfernt am',
        'removed_by' => 'Entfernt von',
        // La réponse de l'annonceur (contrat 2026-12-29-repondre-publiquement-a-un-avis).
        'reply' => 'Antwort des Anbieters',
        'reply_was_removed' => 'Antwort entfernt',
        'reply_messages' => 'Nachrichten zur Antwort',
        'reply_remove' => 'Antwort entfernen',
        'reply_remove_help' => 'Für eine beleidigende oder falsche Antwort oder eine, die private Informationen preisgibt. Die Bewertung bleibt bestehen. Die Antwort wird nicht mehr angezeigt; der Anbieter wird informiert und kann keine weitere veröffentlichen.',
        'reply_removed_done' => 'Antwort entfernt.',
        'reply_restore' => 'Antwort wiederherstellen',
        'reply_restore_help' => 'Die Antwort kehrt unverändert zurück, und der Anbieter wird informiert.',
        'reply_restored_done' => 'Antwort wiederhergestellt.',
    ],
    // Le formulaire : l'avis de l'autre déjà donné, à l'aveugle (décision 2026-12-09-avis-formulaire-note).
    'other_given' => 'Der Anbieter hat seine Bewertung bereits abgegeben: Sie lesen sie, sobald Ihre gesendet ist.',
    // « Mes avis » : à donner, donnés, reçus (contrat 2026-12-10-mes-avis).
    'mine' => [
        'title' => 'Bewertungen',
        'advertiser_title' => 'Bewertungen',
        'view' => 'Anzeigen',
        'empty' => 'Noch keine Bewertungen.',
        'count' => '{0} Keine Bewertungen|{1} :count Bewertung|[2,*] :count Bewertungen',
        'received_count' => '{0} Keine Anbieterbewertungen|{1} :count Anbieterbewertung|[2,*] :count Anbieterbewertungen',
        'to_give' => 'Offene Bewertungen',
        'given' => 'Ihre Bewertungen',
        'received' => 'Anbieterbewertungen',
        // L'annonceur : les avis des membres sur ses offres (décision 2026-12-10-avis-sur-vos-offres).
        // « Vos avis » de l'hôte : celui qu'il a noté (décision 2026-12-10-vos-avis-hote-voyageur).
        'received_offers' => 'Gästebewertungen',
        'received_offers_count' => '{0} Keine Gästebewertungen|{1} :count Gästebewertung|[2,*] :count Gästebewertungen',
    ],
    // Le panneau d'un avis (décision 2026-12-10-avis-panneau).
    'show' => [
        'mine' => 'Ihre Bewertung',
    ],
    // La règle, sous l'en-tête des panneaux de son avis (décision 2026-12-10-avis-photo-et-regle).
    'rule' => [
        'until' => 'Sie können Ihre Bewertung bis zum :date abgeben und ändern, solange die andere Person ihre noch nicht abgegeben hat.',
        'last' => 'Sie können Ihre Bewertung bis zum :date abgeben. Einmal gesendet, lässt sie sich nicht mehr ändern: Beide Bewertungen sind endgültig.',
    ],
    // Trois jours avant la date limite, au client.
    'reminder' => [
        'subject' => 'Letzte Tage für Ihre Bewertung von „:offer“',
        'body' => 'Sie können Ihren Aufenthalt in „:offer“ (:period) bis zum :date bewerten.',
        'sms' => ':app: Sie können Ihren Aufenthalt in „:offer“ bis zum :date bewerten.',
        'sent' => ':count Erinnerung(en) vor Ablauf der Bewertungsfrist gesendet.',
    ],
    // À l'annonceur, au premier avis d'un client (décision 2026-12-25-annonceur-prevenu-d-un-avis) : la note, ou sans elle tant
    // qu'il ne peut pas lire l'avis.
    'notify' => [
        'subject' => 'Neue Bewertung für „:offer“',
        'body' => ':author hat den Aufenthalt in „:offer“ (:period) mit :rating/5 bewertet.',
        'body_hidden' => ':author hat den Aufenthalt in „:offer“ (:period) bewertet. Geben Sie Ihre Bewertung ab, um sie zu lesen.',
        'body_later' => ':author hat den Aufenthalt in „:offer“ (:period) bewertet. Sie können die Bewertung nach dem :date lesen.',
        'sms' => ':app: :author hat den Aufenthalt in „:offer“ mit :rating/5 bewertet.',
        'sms_hidden' => ':app: :author hat den Aufenthalt in „:offer“ bewertet. Geben Sie Ihre Bewertung in der App ab, um sie zu lesen.',
        'sms_later' => ':app: :author hat den Aufenthalt in „:offer“ bewertet. Sie können die Bewertung nach dem :date lesen.',
    ],
];
