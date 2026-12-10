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
    'not_completed' => 'Sie können das Mitglied bewerten, sobald die Anfrage abgeschlossen ist.',
    'edit_expired' => 'Ihre Bewertung kann nicht mehr geändert werden.',
    'notify' => [
        'subject' => 'Sie wurden nach „:offer“ bewertet',
        'body' => ':author hat Sie nach Ihrem Aufenthalt in „:offer“ (:period) mit :rating/5 bewertet.',
        'body_visit' => ':author hat Sie nach Ihrer Besichtigung von „:offer“ (:period) mit :rating/5 bewertet.',
        'sms' => ':app: :author hat Sie nach Ihrem Aufenthalt in „:offer“ mit :rating/5 bewertet.',
        'sms_visit' => ':app: :author hat Sie nach Ihrer Besichtigung von „:offer“ mit :rating/5 bewertet.',
    ],
    // L'invitation du propriétaire, le lendemain d'un séjour terminé (décision 2026-12-07-invitations-avis-sejour).
    'invite' => [
        'title' => 'Mitglied bewerten',
        'subject' => ':guest nach „:offer“ bewerten',
        'body' => 'Der Aufenthalt von :guest :period in „:offer“.',
        'sms' => ':app: Der Aufenthalt von :guest in „:offer“ ist beendet. Bewerten Sie in der App.',
        'open_app' => 'Öffnen Sie die App, um das Mitglied zu bewerten.',
        'sent' => ':count invitation(s) à noter le membre envoyée(s).',
    ],
    // Le type « Avis » des notifications (décision 2026-12-07-invitations-avis-sejour).
    'filter_type' => 'Bewertungen',
    'stays_count' => '{0} Kein abgeschlossener Aufenthalt|{1} :count abgeschlossener Aufenthalt|[2,*] :count abgeschlossene Aufenthalte',
    'to_review' => '{1} :count Bewertung abzugeben|[2,*] :count Bewertungen abzugeben',
    // Le formulaire : l'avis de l'autre déjà donné, à l'aveugle (décision 2026-12-09-avis-formulaire-note).
    'other_given' => 'Das Mitglied hat seine Bewertung bereits abgegeben: Sie lesen sie, sobald Ihre gesendet ist.',
];
