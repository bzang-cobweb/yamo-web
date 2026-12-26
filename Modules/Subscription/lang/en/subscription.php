<?php

// Subscriptions (decision 2026-12-03-abonnements).
return [
    // Le motif d'une demande refusée parce que son compte est vidé.
    'account_deleted' => 'The account has been deleted.',
    // Le motif d'un paiement en attente refusé d'office.
    'target_deleted' => [
        'offer' => 'The listing has been deleted. If you had already paid, contact us.',
        'partner' => 'The partner has been deleted. If you had already paid, contact us.',
    ],
    'navigation_group' => 'Payments',
    'label' => 'Subscription',
    // Sur sa carte de « Messages », en attente de paiement (décision 2026-12-10-carte-abonnement-comme-fil).
    'card_pending' => 'Payment pending',
    'plural' => 'Subscriptions',
    'free' => 'Free',
    'status' => [
        'pending' => 'Awaiting payment',
        'validated' => 'Validated',
        'refused' => 'Refused',
        'cancelled' => 'Cancelled',
    ],
    'methods' => [
        'orange_money' => 'Orange Money',
        'mtn_momo' => 'MTN MoMo',
        'bank_transfer' => 'Bank transfer',
        'cash' => 'Cash',
        'other' => 'Other',
    ],
    'fields' => [
        'name' => 'Name',
        'member' => 'Member',
        'reference' => 'Reference',
        'type' => 'Type',
        'user' => 'Requested by',
        'status' => 'Status',
        'months' => 'Duration',
        'amount' => 'Amount',
        'payment_method' => 'Payment method',
        'payment_reference' => 'Transaction reference',
        'validation_message' => 'Message to the advertiser',
        'period' => 'Period obtained',
        'processed_by' => 'Processed by',
        'processed_at' => 'Processed on',
        'refusal_reason' => 'Refusal reason',
        'created_at' => 'Requested on',
    ],
    'types' => [
        'offer' => 'Offer',
        'partner' => 'Partner',
        'pack' => 'Pack',
        'offer_featured' => 'Featured offer',
        'offer_boosted' => 'Offer featured in the region',
        'partner_featured' => 'Featured partner',
    ],
    'months' => '{1} :count month|[2,*] :count months',
    'choose' => 'Choose a subscription.',
    'actions' => [
        'validate' => 'Validate payment',
        'validate_confirm' => 'Has the payment been received? The display will be extended and the advertiser notified.',
        'validated' => 'Payment validated, display extended.',
        'refuse' => 'Refuse',
        'refused' => 'Subscription refused, the advertiser has been notified.',
    ],
    'help' => [
        'payment_reference' => 'The Mobile Money or bank transfer transaction number, to find it later.',
        'validation_message' => 'Optional. Sent to the advertiser in the thread, under « Subscription validated ». The transaction reference stays internal.',
        'refusal_reason' => 'Sent to the advertiser: for example « No payment received with this reference ».',
    ],
    'notify' => [
        'greeting' => 'Hello :name,',
        'salutation' => 'The :app team',
        // L'abonnement, en tête du texte (décision 2026-12-04-notification-abonnement).
        // Une demande dans le fil : sa fin d'affichage d'alors.
        // Une étape validée du fil : sa fin d'affichage.
        'until' => 'until :date',
        'plan' => 'Subscription: :duration · :amount',
        'open' => 'View',
        'requested' => [
            'title' => 'Subscription request',
            'body' => 'To extend « :title » by :duration, pay :amount with the reference :reference in the payment note. The display will be extended as soon as the payment is received.',
            'body_pack' => 'To activate “:title” for :duration, pay :amount with the reference :reference. The pack starts as soon as the payment is received.',
            'body_promotion' => 'To promote “:title” for :duration, pay :amount with the reference :reference. The promotion will start or be extended as soon as the payment is received.',
            'body_team' => 'Payment expected from :name for “:title”, :duration: :amount, reference :reference.',
        ],
        'validated' => [
            'title' => 'Subscription validated',
            'body' => 'Payment received: « :title » is displayed until :date.',
            'body_paused' => 'Payment received for “:title”.',
            'body_pack' => 'Payment received: “:title” runs until :date.',
            'body_promotion' => 'Payment received: “:title” is promoted until :date.',
        ],
        'refused' => [
            'title' => 'Subscription refused',
            'body' => 'The payment for extending « :title » (reference :reference) was not validated: :reason',
            'body_pack' => 'The payment for “:title” (reference :reference) was not validated: :reason',
        ],
        'cancelled' => [
            'title' => 'Extension cancelled',
            'body' => 'The unpaid extension of “:title” (reference :reference) was cancelled. Nothing is due.',
        ],
    ],
    // Les rappels d'un pack (contrat 2026-12-22-rappels-de-fin-de-pack) : bientôt terminé, terminé, premier achat impayé.
    'reminder' => [
        // Sur la carte de « Messages » : « Abonnement · Rappel ».
        'card' => 'Reminder',
        'action' => 'Remind',
        'action_today' => 'Already reminded today',
        'action_heading' => 'Send a reminder?',
        'action_to' => 'To :name, by email and SMS according to their settings, and in the pack conversation:',
        'action_never' => 'No reminder sent for this pack yet.',
        'action_last' => 'Last reminder: :date.',
        'action_send' => 'Send',
        'action_sent' => 'Reminder sent.',
        'action_nothing' => 'Nothing left to remind for this pack.',
        'button' => 'View',
        'sent' => ':count pack reminder(s) sent.',
        'extend' => 'You can extend it from the app.',
        'extend_promotion' => 'You can extend it from the app.',
        'renewal' => 'The payment for the extension is not confirmed yet: :amount, with the reference :reference in the payment note. If you have already paid, please ignore this message.',
        'ending' => [
            'title' => 'Ending soon',
            'pack' => '“:title” ends on :date.',
            'partner' => 'The subscription of “:title” ends on :date.',
            'promotion' => 'The “:kind” promotion of “:title” ends on :date.',
            'effect_offers' => '{1} Its offer will no longer be displayed.|[2,*] Its :count offers will no longer be displayed.',
            'effect_partner' => 'The partner will no longer be displayed.',
            'effect_kept' => [
                'offer_featured' => 'The offer will stay displayed, but will no longer be featured.',
                'offer_boosted' => 'The offer will stay displayed, but will no longer be featured in the region.',
                'partner_featured' => 'The partner will stay displayed, but will no longer be featured.',
            ],
        ],
        'last_day' => [
            'title' => 'Ends today',
            'pack' => '“:title” ends today, :date.',
            'partner' => 'The subscription of “:title” ends today, :date.',
            'promotion' => 'The “:kind” promotion of “:title” ends today, :date.',
        ],
        'payment' => [
            'title' => 'Payment pending',
            'body' => 'The payment for “:title” is not confirmed yet: :amount, with the reference :reference in the payment note. Everything starts as soon as it is received. If you have already paid, please ignore this message.',
            'body_promotion' => 'The payment for the “:kind” promotion of “:title” is not confirmed yet: :amount, with the reference :reference in the payment note. Everything starts as soon as it is received. If you have already paid, please ignore this message.',
        ],
    ],
    // « Prolonger » sur la carte d'une offre ou d'un partenaire, et son message.
    // La page de l'abonnement d'une offre ou d'un partenaire (décision 2026-12-04-page-abonnement).
    'history' => [
        'menu' => 'Subscription',
        'title' => 'Subscription',
        'empty' => 'No subscription yet: the free period runs, then « Extend » offers the subscriptions.',
        'detail' => 'Reference :reference · :date',
        'period' => 'From :from to :to',
        'pending' => 'To pay with the reference :reference as the payment reason. The display will be extended as soon as the payment is received.',
    ],
    // Les lignes d'« Info » d'une notification d'abonnement (décision 2026-12-04-info-reference-abonnement).
    'info' => [
        // Le menu ⋮ d'une conversation d'abonnement, et le titre de son panneau (décision 2026-12-09-info-paiement).
        'menu' => 'Payment',
        'valid_until' => 'Valid until',
    ],
    // Les messages d'un abonnement (décision 2026-12-04-messages-abonnement).
    'message' => [
        'title' => 'Message',
        'write' => 'Write',
        'form_title' => 'Write to the team',
        'field' => 'Your message',
        'placeholder' => 'Your message to the team…',
        'about' => 'Reference :reference',
        'submit' => 'Send',
        'sent' => 'Message sent.',
        'subject' => 'Message about subscription :reference',
        'reply' => 'Reply',
        'list' => 'Messages',
        'none' => 'No messages.',
        'reply_field' => 'Your reply',
        'awaiting_filter' => 'Unanswered messages',
        'replied' => 'Reply sent.',
    ],
    // Les compteurs du menu au back-office : « Abonnements » et « Packs ».
    'badge' => [
        'pending' => '{1} :count awaiting payment|[2,*] :count awaiting payment',
        'unread' => '{1} :count pack with unread messages|[2,*] :count packs with unread messages',
    ],
    'extend' => 'Extend',
    // L'étape de confirmation de l'abonnement d'un partenaire (décision 2026-12-16-abonnement-partenaire-confirmation).
    'confirm' => [
        'pack_pending_text' => 'Your pack is saved and the listing has its place in it. Pay it with the reference below: it starts as soon as the payment is received. You will find this information in “My packs”.',
        'pack_validated_text' => 'Your pack has started.',
        'pending_title' => 'Confirmation',
        'pending_text' => 'Your request is recorded. Pay it with its reference below: the display starts or is extended once the payment is received. You will find this information in the subscription thread.',
        'validated_title' => 'Confirmation',
        'validated_text' => 'Your partner is displayed in the app for its duration.',
    ],
    'form' => [
        // Le texte du formulaire « Abonnement » d'un partenaire, comme celui de « Packs » (décision
        // 2026-12-16-abonnement-partenaire-texte).
        'partner_intro' => 'A subscription lets you display your partner in the app for its duration. A paid subscription is settled outside the app; the display starts or is extended once the payment is received.',
        // Le titre du panneau d'un partenaire (décision 2026-12-16-partenaire-choisir-un-abonnement).
        'choose_title' => 'Subscription',
        'field' => 'Subscription',
        'ended' => 'Not displayed for now.',
        // Jamais affiché, sans dates (décision 2026-12-05-formules-pas-encore-affiche).
        // Fini sans abonnement encore (décision 2026-12-05-pas-affiche-sans-abonnement).
        'not_subscribed' => 'Not displayed for now.',
        'never' => 'Not displayed yet.',
        'payment' => 'A paid subscription is paid outside the app: the reference and payment instructions arrive in your notifications, and the display is extended as soon as the payment is received.',
        'submit' => 'Choose this subscription',
        'sent' => 'Subscription chosen. If it is paid, the reference and payment instructions are in your notifications.',
        // Un partenaire : le formulaire rechargé montre la référence et le paiement (décision 2026-12-16-abonnement-partenaire-confirmation).
        'chosen' => 'Subscription chosen.',
    ],
    'plans' => [
        'label' => 'Subscription',
        'plural' => 'Subscriptions',
        'type' => 'For',
        'country' => 'Country',
        'months' => 'Duration (months)',
        'price' => 'Price',
        'active' => 'Offered',
        'help_price' => 'In the country currency. 0: free, extended at once.',
        'help_active' => 'Unchecked, it no longer appears in Pricing nor when choosing a subscription; running subscriptions and packs stay visible.',
        'starts_at' => 'Offered from',
        'expires_at' => 'Offered until',
        'help_period' => 'Offered from this date.',
        'help_expires_at' => 'Empty: no end, offered without limit. Outside the period, it no longer appears in Pricing nor when choosing a subscription; running subscriptions and packs stay visible.',
        'period' => 'Period',
        'period_between' => 'From :from to :until',
        'period_from' => 'From :date, no end',
        'period_until' => 'Until :date',
        // Décision 2026-12-13-formule-une-seule-fois.
        'once_per_target' => 'Once per offer or partner',
        'once_per_target_short' => 'Once only',
        'help_once_per_target' => 'When checked, an offer or partner that already had it no longer sees it among the subscriptions offered.',
        'unique' => 'A subscription of this duration and number of listings already exists for this type and country.',
    ],
    // Des jours ajoutés par l'équipe (contrat 2026-12-23-ajouter-des-jours-a-un-pack).
    'days' => [
        'title' => 'Days added',
        'count' => '{1} :count day|[2,*] :count days',
        // Dans le fil, où Stay signe déjà.
        'added_in_thread' => [
            'pack' => ':days added to “:title”.',
            'partner' => ':days added to the subscription of “:title”.',
            'promotion' => ':days added to the “:kind” promotion of “:title”.',
        ],
        // En e-mail et SMS.
        'added' => [
            'pack' => 'The :app team has added :days to “:title”.',
            'partner' => 'The :app team has added :days to the subscription of “:title”.',
            'promotion' => 'The :app team has added :days to the “:kind” promotion of “:title”.',
        ],
        'end' => [
            'pack' => 'It now ends on :date.',
            'partner' => 'It now ends on :date.',
            'promotion' => 'It now ends on :date.',
        ],
        'restarted' => [
            'pack' => 'It is running again, until :date.',
            'partner' => 'It is running again, until :date.',
            'promotion' => 'It is running again, until :date.',
        ],
        'action' => 'Add days',
        'submit' => 'Add',
        'field' => 'Number of days',
        'ends' => 'End of the pack',
        'reason' => 'Reason',
        'reason_help' => 'For the team only: the member does not see it.',
        'paused' => 'paused: its remaining days will follow on reactivation',
        'to' => ':name will be told by email and SMS according to their settings, and in the pack conversation.',
        'to_suspended' => '{1} :name is suspended: the message will wait in the pack conversation, without email or SMS.|[2,*] :name are suspended: the message will wait in the pack conversation, without email or SMS.',
        'to_nobody' => 'Nobody will be told: no account reads this pack conversation.',
        'done' => 'Days added.',
        'changed' => 'Nothing was added: this pack has changed in the meantime. Check its end date.',
        'date' => 'Date',
        'by' => 'By',
    ],
    'user_plural' => 'Member subscriptions',
    'pack' => [
        // Sa page au back-office (contrat 2026-12-22-page-packs-back-office).
        'admin' => [
            'plural' => 'Packs',
            'places' => 'Places',
            'state' => 'State',
            'plan' => 'Current plan',
            'contents' => 'Contents',
            'open' => 'View the pack',
        ],
        'delete_title' => 'Delete the pack',
        'offers_link' => 'Listings',
        // Le titre de la liste des offres d'un pack, le nom du pack dessous (décision 2026-12-15-pack-offres-titre-offres).
        'offers_title' => 'Pack listings',
        'members' => 'Listings in the pack',
        'offers' => '{1} :count listing|[2,*] :count listings',
        'open' => 'See its listings',
        'no_offer' => 'No listing in this pack: add some.',
        'remove_text' => 'Its place in “:pack” is freed. It will no longer be shown until it joins a pack.',
        'remove_one' => 'Remove from the pack',
        'mine' => 'My packs',
        'page_title' => 'Pack',
        'title' => '{1} Pack :count listing|[2,*] Pack :count listings',
        'occupied' => '{1} :used/:count listing|[2,*] :used/:count listings',
        'until' => 'Until :date',
        'ended_on' => 'Ended on :date',
        'extended_until' => 'Extended until :date',
        'paused' => 'Paused',
        'running' => 'Running',
        'per_month' => ':price / month',
        'count' => '{0} No pack|{1} :count pack|[2,*] :count packs',
        'running_until' => 'Running until :date',
        // Ses pastilles, comme celles d'un partenaire (décision 2026-12-17-pastilles-des-packs).
        'expires_on' => 'Expires on :date',
        'expires_in' => 'Expires in :count days',
        'expires_tomorrow' => 'Expires tomorrow',
        'expires_today' => 'Expires today',
        'expired_on' => 'Expired on :date',
        'ended' => 'Ended',
        'count_running' => '{0} No running pack|{1} :count running pack|[2,*] :count running packs',
        'line_pending' => '{1} :count pending|[2,*] :count pending',
        'line_running' => '{1} :count running|[2,*] :count running',
        'empty' => 'No pack yet.',
        'add' => 'Add listings',
        // Le titre de son panneau (« formulaire ajouter des offres titre du panel sélectionner des offres »).
        'add_title' => 'Select listings',
        'offers_field' => 'Listings',
        'offers_placeholder' => 'Choose listings',
        'free_places' => '{0} No free place|{1} :count free place|[2,*] :count free places',
        'choose' => 'Choose offered listings.',
        'too_many' => '{0} No free place left.|{1} Only one free place.|[2,*] At most :count free places.',
        'add_submit' => 'Add',
        'added' => 'Listings added to the pack.',
        'removed' => 'Listing removed from the pack.',
        'remove_confirm' => 'Remove this listing from the pack? It will no longer be shown until it joins a pack.',
        'free_for' => '{1} Free trial for :count month|[2,*] Free trial for :count months',
        'per_item' => 'That is :price per listing',
        'items' => '{1} :count listing|[2,*] :count listings',
        'places' => '{1} :count free place · until :date|[2,*] :count free places · until :date',
        'used' => '{1} Pack · :used of :count listing|[2,*] Pack · :used of :count listings',
        'max_items' => 'Number of listings',
        'help_max_items' => 'How many listings a subscription of this plan covers; 1 for a partner.',
        // Acheter un pack (contrat 2026-12-14-acheter-un-pack).
        'awaiting_payment' => 'Awaiting payment',
        'refused' => 'Refused',
        'buy' => 'Take a pack',
        // Le bouton du bas de « Mes packs », vers « Packs » : on vient d'abord comparer (« renomme en Voir les packs »).
        'see' => 'See the packs',
        'buy_one' => 'Take this pack',
        'buy_text' => 'You will receive the reference and payment instructions. The pack starts as soon as the payment is received, for one month.',
        'buy_free_text' => 'It starts today.',
        'buy_free_submit' => 'Start the free trial',
        // « Prendre un pack » depuis la page d'une offre (décision 2026-12-16-prendre-un-pack-depuis-une-offre).
        'no_room' => 'None of your packs has room for this listing.',
        'available' => '{1} :count pack available|[2,*] :count packs available',
        // « Les packs » depuis « Mes packs » (décision 2026-12-16-les-packs-en-panneau).
        'taken' => 'Pack taken. If it is paid, its reference and payment are in “My packs”.',
        'buy_new' => 'Take a new pack',
        'name_help' => 'Give your pack a name to find it easily among your packs. You can change it from its page.',
        'plan_field' => 'Plan',
        'save' => 'Save',
        // La confirmation suit un pack payant : elle donne sa référence et le paiement (décision
        // 2026-12-18-prendre-un-pack-confirmation).
        'taken_for_offer' => 'Pack taken, the listing is in it.',
        'bought' => 'Pack requested: its reference and payment are in “My packs”.',
        'bought_free' => 'Free trial started: add your offers from “My packs”.',
        'choose_title' => 'Choose a pack',
        'choose_submit' => 'Add to the pack',
        'extend' => 'Extend this pack',
        'view' => 'View the pack',
        'thread' => 'Messages',
        'none' => 'In no pack',
        'menu_rename' => 'Rename',
        'menu_delete' => 'Delete',
        'name_label' => 'Name',
        'places_used' => '{1} :used/:count place|[2,*] :used/:count places',
        'rename' => 'Rename the pack',
        'rename_submit' => 'Save',
        'renamed' => 'Pack renamed.',
        'delete' => 'Delete the pack',
        'delete_confirm' => 'Delete this pack? Its request, payments and messages with the team will be deleted, and its offers will leave it. This cannot be undone.',
        'deleted' => 'Pack deleted.',
    ],
    // La page « Tarifs » (décision 2026-12-04-page-tarifs).
    'pricing' => [
        // L'entrée du menu ⋮ de « Mes offres » et « Mes partenaires » (décision 2026-12-04-menu-abonnements).
        'menu' => 'Pricing',
        // Celui des partenaires, dans « Espace partenaire » et en titre de leur liste (décision 2026-12-17-tarifs-partenaires-abonnements).
        'partner_menu' => 'Subscriptions',
        'from' => 'From :price per month',
        'per_month' => ':price per month',
        'trial_short' => 'Free trial',
        'saving' => '−:percent%',
        'trial' => '{1} Free trial for :count month|[2,*] Free trial for :count months',
        'title' => 'Pricing',
        // Le titre de « Tarifs » des offres : leurs abonnements sont des packs (« renommer titre tarifs par packs »).
        'offer_title' => 'Packs',
        'type' => 'For',
        'types' => [
            'offer' => 'Offers',
            'partner' => 'Partners',
            'offer_featured' => 'Featured',
            'offer_boosted' => 'Featured in the region',
            'partner_featured' => 'Featured partner',
        ],
        'empty' => 'No subscription offered for now.',
        'intro' => 'A paid and validated subscription to be displayed.',
        // En tête de « Packs » : à quoi sert un pack (« afficher un message qui indique à quoi sert un pack »).
        // Avec son paiement (« mentionner aussi le paiement d'un pack »), en deux phrases (« texte trop long »).
        'offer_intro' => 'A pack lets you group and display your listings for its duration. A paid pack is settled outside the app and starts once the payment is received.',
    ],
    // Promoting a listing, through packs (contract 2026-12-18-mise-en-avant-par-packs).
    // Supprimer l'abonnement d'un partenaire ou d'une annonce (décision 2026-12-18-supprimer-abonnement-partout).
    'delete' => [
        'title' => 'Delete subscription',
        'confirm' => 'Delete this subscription? Its request, payments and messages with the team will be deleted. This cannot be undone.',
        'done' => 'Subscription deleted.',
    ],
    // Annuler une prolongation en attente (contrat 2026-12-23-annuler-une-prolongation-impayee).
    'cancel_extension' => [
        'title' => 'Cancel the extension',
        'confirm_pack' => 'Your pack does not change. If you have already paid, do not cancel: write to us from “Messages”.',
        'confirm' => 'Your current subscription does not change. If you have already paid, do not cancel: write to us from “Messages”.',
        'done' => 'Extension cancelled.',
        'processed' => 'This request has already been processed: it can no longer be cancelled.',
    ],
    'promotion' => [
        'none' => 'No subscription yet',
        'extend' => 'Extend the subscription',
        'view' => 'View the listing',
        'chosen' => 'Plan chosen.',
        'pending_text' => "Your request is saved. Pay it with the reference below: the promotion starts or is extended as soon as the payment is received. You will find this information on the listing's page.",
        'validated_text' => 'Your listing is promoted for its duration.',
        'submit' => 'Choose this plan',
        'offer_featured' => [
            'label' => 'Featured',
            'title' => 'Featured subscription',
            'intro' => 'Your listing appears in the “Featured” block of the home page and at the top of the search for its duration. This subscription is for this listing only: it cannot be moved to another one. Your listing must be published and displayed (in a running pack) to be promoted. A paid plan is settled outside the app; the promotion starts or is extended as soon as the payment is received.',
            // Le bloc « Aucun abonnement pour l'instant » de sa page : à quoi sert l'abonnement, en détail (décision
            // 2026-12-19-mise-en-avant-explication).
            'details' => "With this subscription, your listing is promoted for the whole period you choose:\n• it appears in the “Featured” block at the top of the home page, seen by every visitor in its country; the listings in this block are drawn at random from the featured ones each time it is shown: when there are more of them than places, yours is not there every time;\n• it comes first in search results, ahead of other listings.\nThis subscription is for this listing only: it cannot be moved to another one.\nYour listing must be published and displayed (in a running pack) to be promoted.\nA paid plan is paid outside the app with its reference, and the promotion starts as soon as the payment is received.",
            'buy' => 'Feature',
            'until' => 'Featured until :date',
        ],
        'offer_boosted' => [
            'label' => 'Featured in the region',
            'title' => 'Featured in the region subscription',
            'intro' => "Your listing comes first in its region's carousel on the home page and in search results in its region, after the “Featured” listings, for its duration. This subscription is for this listing only: it cannot be moved to another one. Your listing must be published and displayed (in a running pack) to be promoted. A paid plan is settled outside the app; the promotion starts or is extended as soon as the payment is received.",
            // Le bloc « Aucun abonnement pour l'instant » de sa page : à quoi sert l'abonnement, en détail (décision
            // 2026-12-19-mise-en-avant-explication).
            'details' => "With this subscription, your listing is promoted in its region for the whole period you choose:\n• it comes first in its region's carousel on the home page, the one visitors looking in that region see;\n• it comes first in search results in its region, right after the “Featured” listings;\n• it stays ahead of the region's other listings; featured listings are drawn at random among themselves each time it is shown: when there are more of them than places, yours is not there every time.\nThis subscription is for this listing only: it cannot be moved to another one.\nYour listing must be published and displayed (in a running pack) to be promoted.\nA paid plan is paid outside the app with its reference, and the promotion starts as soon as the payment is received.",
            'buy' => 'Feature in the region',
            'until' => 'Featured in the region until :date',
        ],
        'partner_featured' => [
            'label' => 'Featured',
            'title' => 'Featured subscription',
            'intro' => 'Your partner comes first in the home page partner carousel and on the “Partners” page for its duration. It must be displayed (its subscription running) to be promoted. A paid plan is settled outside the app; the promotion starts or is extended as soon as the payment is received.',
            // What the subscription is for, in detail, above its plans (contract 2026-12-20-partenaire-en-vedette).
            'details' => "With this subscription, your partner is promoted for the whole period you choose:\n• it comes first in the home page partner carousel, seen by every visitor in its country; featured partners are drawn at random among themselves each time it is shown: when there are more of them than places, yours is not there every time;\n• it comes first on the “Partners” page.\nIt must be displayed (its subscription running) to be promoted.\nA paid plan is paid outside the app with its reference, and the promotion starts as soon as the payment is received.",
            'buy' => 'Feature',
            'until' => 'Featured until :date',
            'view' => 'See the partner',
            'pending_text' => "Your request is saved. Pay it with its reference below: the promotion starts or is extended as soon as the payment is received. You will find this information on the partner's page, under “Featured”.",
            'validated_text' => 'Your partner is promoted for its duration.',
        ],
    ],
];
