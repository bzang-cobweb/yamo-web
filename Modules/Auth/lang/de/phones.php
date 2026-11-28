<?php

// „Meine Telefonnummern“: die Hauptnummer und die weiteren Nummern (Entscheidung 2026-11-27-plusieurs-numeros).
return [
    'title' => 'Weitere Nummern',
    'list' => [
        'title' => 'Telefonnummern',
        'create' => 'Nummer hinzufügen',
        'primary' => 'Hauptnummer',
        'no_primary' => 'Keine Hauptnummer',
        'add_primary' => 'Hinzufügen',
        'change' => 'Ändern',
        'verify' => 'Bestätigen',
        'not_verified' => 'nicht bestätigt',
        'make_primary' => 'Als Hauptnummer festlegen',
        'make_primary_confirm' => 'Diese Nummer für die Anmeldung und den Empfang Ihrer Codes verwenden? Ihre aktuelle Hauptnummer bleibt in Ihren Nummern.',
        'made_primary' => 'Hauptnummer geändert.',
        'remove' => 'Entfernen',
        'remove_confirm' => 'Diese Nummer entfernen?',
        'removed' => 'Nummer entfernt.',
        // Depuis la carte : un code au numéro, puis vérifié ou supprimé (décision 2026-11-28-numeros-depuis-les-cartes).
        'delete' => 'Löschen',
        'verified' => 'Nummer bestätigt.',
    ],
    'form' => [
        'title' => 'Nummer hinzufügen',
        'phone' => 'Nummer',
        'help' => 'Ein Code wird per SMS an diese Nummer gesendet.',
        'saved' => 'Nummer hinzugefügt.',
    ],
    'errors' => [
        'primary' => 'Dies ist bereits Ihre Hauptnummer.',
        'duplicate' => 'Diese Nummer ist bereits in Ihren Nummern.',
    ],
    'verified_at' => 'Bestätigt am',
    'added_at' => 'Hinzugefügt am',
];
