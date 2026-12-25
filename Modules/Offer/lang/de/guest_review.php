<?php

// Die Bewertung eines Mitglieds durch den Eigentümer, nach einer abgeschlossenen Anfrage (Entscheidung 2026-12-07-noter-le-membre).
return [
    'button' => 'Ihre Bewertung abgeben',
    'create_title' => 'Ihre Bewertung abgeben',
    'edit_title' => 'Ihre Bewertung ändern',
    // Son avis donné, sur la page de la demande (décision 2026-12-07-avis-proprietaire-page-demande).
    'mine' => 'Ihre Bewertung',
    'rating' => 'Bewertung',
    'comment' => 'Kommentar',
    'comment_placeholder' => 'Pünktlichkeit, Umgang mit der Unterkunft, Kommunikation…',
    'save' => 'Bewertung veröffentlichen',
    'saved' => 'Bewertung gespeichert.',
    'not_completed' => 'Sie können den Gast bewerten, sobald die Buchung abgeschlossen ist.',
    'notify' => [
        'subject' => 'Sie wurden nach „:offer“ bewertet',
        'body' => ':author hat Sie nach Ihrem Aufenthalt in „:offer“ (:period) mit :rating/5 bewertet.',
        'body_visit' => ':author hat Sie nach Ihrer Besichtigung von „:offer“ (:period) mit :rating/5 bewertet.',
        'sms' => ':app: :author hat Sie nach Ihrem Aufenthalt in „:offer“ mit :rating/5 bewertet.',
        'sms_visit' => ':app: :author hat Sie nach Ihrer Besichtigung von „:offer“ mit :rating/5 bewertet.',
        // Tant que le membre peut encore donner son avis : sans la note (décision 2026-12-12-noter-le-client-en-premier).
        'body_hidden' => ':author hat Sie nach Ihrem Aufenthalt in „:offer“ (:period) bewertet. Geben Sie Ihre Bewertung ab, um sie zu lesen.',
        'body_hidden_visit' => ':author hat Sie nach Ihrer Besichtigung von „:offer“ (:period) bewertet. Geben Sie Ihre Bewertung ab, um sie zu lesen.',
        'sms_hidden' => ':app: :author hat Sie nach Ihrem Aufenthalt in „:offer“ bewertet. Geben Sie Ihre Bewertung in der App ab, um sie zu lesen.',
        'sms_hidden_visit' => ':app: :author hat Sie nach Ihrer Besichtigung von „:offer“ bewertet. Geben Sie Ihre Bewertung in der App ab, um sie zu lesen.',
    ],
    // Trois jours avant la date limite des avis, à l'annonceur.
    'reminder' => [
        'subject' => 'Letzte Tage, um :guest nach „:offer“ zu bewerten',
        'body' => 'Sie können :guest nach dem Aufenthalt in „:offer“ (:period) bis zum :date bewerten.',
        'sms' => ':app: Sie können :guest nach dem Aufenthalt in „:offer“ bis zum :date bewerten.',
    ],
    // L'invitation du propriétaire, le lendemain d'un séjour terminé (décision 2026-12-07-invitations-avis-sejour).
    'invite' => [
        'title' => 'Gast bewerten',
        'subject' => ':guest nach „:offer“ bewerten',
        'body' => 'Der Aufenthalt von :guest :period in „:offer“.',
        'sms' => ':app: Der Aufenthalt von :guest in „:offer“ ist beendet. Bewerten Sie in der App.',
        'open_app' => 'Öffnen Sie die App, um den Gast zu bewerten.',
        'sent' => ':count Einladung(en) zur Bewertung des Gastes gesendet.',
    ],
    // Le type « Avis » des notifications (décision 2026-12-07-invitations-avis-sejour).
    'filter_type' => 'Bewertungen',
    'to_review' => '{1} :count Bewertung abzugeben|[2,*] :count Bewertungen abzugeben',
    // Le formulaire : l'avis de l'autre déjà donné, à l'aveugle (décision 2026-12-09-avis-formulaire-note).
    'other_given' => 'Der Gast hat seine Bewertung bereits abgegeben: Sie lesen sie, sobald Ihre gesendet ist.',
];
