<?php

// Reviews on offers (decision 2026-11-19-contrat-avis-offres).
return [
    'rating' => 'Rating',
    'comment' => 'Comment',
    'comment_placeholder' => 'Tell others about your experience',
    'create_title' => 'Write a review',
    'edit_title' => 'Edit your review',
    'save' => 'Post your review',
    'saved' => 'Thank you, your review is posted.',
    // Pas encore public : l'autre n'a pas donné le sien.
    'saved_pending' => "Review saved. It will be public after the other person's, or after :date.",
    'delete' => 'Delete',
    // Son formulaire (décision 2027-01-01-supprimer-avis-formulaire).
    'delete_form' => [
        'title' => 'Delete your review',
        'again' => 'Your review will be deleted. You can write another one until :date.',
        'last' => 'Your review will be deleted. The deadline has passed: you will not be able to write another one for this stay.',
    ],
    'deleted' => 'Your review is deleted.',
    // Pas encore de séjour ou de visite terminé (décision 2026-11-22-avis-apres-demande-terminee).
    'not_completed' => 'You can review this offer after a completed stay.',
    // Décision 2026-12-06-vente-arbitrages-audit.
    'not_for_sale' => 'Offers for sale cannot be reviewed.',
    // Décision 2026-12-02-avis-modifiable-14-jours.
    'edit_expired' => 'The period for leaving your review is over.',
    // Retiré par l'équipe (contrat 2026-12-25-moderation-et-delai-des-avis).
    'removed' => 'Your review was removed by the team: you cannot leave another one for this stay.',
    'removed_by_team' => 'Removed by the Stay team',
    'view_booking' => 'View the booking',
    // Le bouton de la fiche vers tous les avis (décision 2026-12-29-voir-l-avis).
    'see_all' => '{1} See the review|[2,*] See all :count reviews',
    // Les deux donnés (décision 2026-12-08-avis-figes-une-fois-les-deux-donnes).
    'locked' => 'Both reviews have been given: they can no longer be changed.',
    // La réponse publique de l'annonceur (contrat 2026-12-29-repondre-publiquement-a-un-avis).
    'reply' => [
        'write' => 'Reply',
        'edit' => 'Edit my reply',
        'mine' => 'Your reply',
        'placeholder' => 'Thank them, explain…',
        'help' => 'Public: everyone will read it below the review.',
        'publish' => 'Publish the reply',
        'save' => 'Save',
        'published' => 'Your reply is published.',
        'saved' => 'Your reply is updated.',
        'delete' => 'Delete',
        'delete_form' => ['title' => 'Delete your reply', 'again' => 'Your reply will be deleted. You can publish another one.'],
        'deleted' => 'Your reply is deleted.',
        'removed' => 'Your reply was removed by the team: you cannot publish another one.',
        'removed_by_team' => 'Removed by the Stay team',
        // Au client, par e-mail.
        'notify' => ['subject' => ':author replied to your review of “:offer”', 'body' => ':author replied to your review of “:offer” (:period). The reply is public, below your review.'],
    ],
    'resource' => [
        // Un avis signalé (contrat 2027-01-01-signaler-un-avis).
        'reports' => 'Reports to handle',
        'reports_count' => '{1} :count report|[2,*] :count reports',
        'singular' => 'review',
        'plural' => 'Reviews',
        'offer' => 'Offer',
        'author' => 'Author',
        'rating' => 'Rating',
        'comment' => 'Comment',
        'created_at' => 'Date',
        // La page « Avis » et le retrait (contrat 2026-12-25-moderation-et-delai-des-avis).
        'clients' => 'From guests',
        'owners' => 'From advertisers',
        'subject_offer' => 'Listing',
        'subject_guest' => 'Rated guest',
        'state' => 'State',
        'pending' => 'Not public yet',
        'public' => 'Public',
        'removed' => 'Removed',
        'country' => 'Country',
        'from' => 'From',
        'until' => 'Until',
        'booking' => 'Booking',
        'other' => 'The other review for this stay',
        'none' => 'Not given',
        'of_guest' => "Guest's review",
        'of_owner' => "Advertiser's review",
        'remove' => 'Remove',
        'remove_help' => 'For a review that is insulting, false or reveals private information; never because it is negative. It will no longer be shown or count in the ratings. Its author is told and cannot leave another one.',
        'reason' => 'Reason',
        'reason_help' => 'Told to the author, with the rule.',
        'note' => 'Message to the author',
        'note_help' => 'Optional, added to their thread. Never say who complained.',
        'removed_done' => 'Review removed.',
        'restore' => 'Put back',
        'restore_help' => 'The review and the rating return as they were, and its author is told.',
        'restored_done' => 'Review put back.',
        'removed_at' => 'Removed on',
        'removed_by' => 'Removed by',
        // La réponse de l'annonceur (contrat 2026-12-29-repondre-publiquement-a-un-avis).
        'reply' => 'Reply from the advertiser',
        'reply_was_removed' => 'Reply removed',
        'reply_messages' => 'Messages about the reply',
        'reply_remove' => 'Remove the reply',
        'reply_remove_help' => 'For a reply that is insulting, false or reveals private information. The review stays in place. The reply will no longer be shown; the advertiser is told and cannot publish another one.',
        'reply_removed_done' => 'Reply removed.',
        'reply_restore' => 'Put the reply back',
        'reply_restore_help' => 'The reply returns as it was, and the advertiser is told.',
        'reply_restored_done' => 'Reply put back.',
    ],
    // Le formulaire : l'avis de l'autre déjà donné, à l'aveugle (décision 2026-12-09-avis-formulaire-note).
    'other_given' => 'The advertiser has already left their review: you will read it once yours is sent.',
    // « Mes avis » : à donner, donnés, reçus (contrat 2026-12-10-mes-avis).
    'mine' => [
        'title' => 'Reviews',
        'advertiser_title' => 'Reviews',
        'view' => 'Show',
        'empty' => 'No reviews yet.',
        'count' => '{0} No reviews|{1} :count review|[2,*] :count reviews',
        'received_count' => '{0} No advertiser reviews|{1} :count advertiser review|[2,*] :count advertiser reviews',
        'to_give' => 'Reviews to give',
        'given' => 'Your reviews',
        'received' => 'Advertiser reviews',
        // L'annonceur : les avis des membres sur ses offres (décision 2026-12-10-avis-sur-vos-offres).
        // « Vos avis » de l'hôte : celui qu'il a noté (décision 2026-12-10-vos-avis-hote-voyageur).
        'received_offers' => 'Guest reviews',
        'received_offers_count' => '{0} No guest reviews|{1} :count guest review|[2,*] :count guest reviews',
    ],
    // Le panneau d'un avis (décision 2026-12-10-avis-panneau).
    'show' => [
        'mine' => 'Your review',
    ],
    // La règle, sous l'en-tête des panneaux de son avis (décision 2026-12-10-avis-photo-et-regle).
    'rule' => [
        'until' => 'You have until :date to leave and edit your review, as long as the other person has not left theirs.',
        'last' => 'You have until :date to leave your review. Once sent, it can no longer be changed: both reviews are final.',
    ],
    // Trois jours avant la date limite, au client.
    'reminder' => [
        'subject' => 'Last days to review “:offer”',
        'body' => 'You have until :date to review your stay at “:offer” (:period).',
        'sms' => ':app: you have until :date to review your stay at “:offer”.',
        'sent' => ':count reminder(s) before the review deadline sent.',
    ],
    // À l'annonceur, au premier avis d'un client (décision 2026-12-25-annonceur-prevenu-d-un-avis) : la note, ou sans elle tant
    // qu'il ne peut pas lire l'avis.
    'notify' => [
        'subject' => 'New review of “:offer”',
        'body' => ':author gave a rating of :rating/5 after their stay at “:offer” (:period).',
        'body_hidden' => ':author left a review after their stay at “:offer” (:period). Leave yours to read it.',
        'body_later' => ':author left a review after their stay at “:offer” (:period). You can read it after :date.',
        'sms' => ':app: :author gave a rating of :rating/5 after their stay at “:offer”.',
        'sms_hidden' => ':app: :author left a review after their stay at “:offer”. Leave yours in the app to read it.',
        'sms_later' => ':app: :author left a review after their stay at “:offer”. You can read it after :date.',
    ],
];
