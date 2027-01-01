<?php

namespace Bza\Form\Support;

use Illuminate\Support\Str;

/**
 * An item of a list (`Listing`): title, subtitle, photo, rating, highlighted
 * sentence and quoted message, and what the app can
 * do with it: open it in a form bound to the record (`edit`), remove it
 * after confirmation (`delete`, submission described like a form's).
 */
final class ListItem
{
    /** @var array{form: string, record: string}|null */
    private ?array $edit = null;

    /** Photo of the item (absolute URL), displayed above the title; none by default. */
    private ?string $image = null;

    /** A person's initials, shown in a circle when there is no photo (decision 2026-12-05-membres-initiales). */
    private ?string $initials = null;

    /** Average rating and number of ratings; none by default. */
    private ?float $ratingAverage = null;

    private int $ratingCount = 0;

    /** The number of ratings written after the stars (« (12) »), decision 2026-12-02-mes-offres-avis-favoris. */
    private bool $ratingCountShown = false;

    private bool $ratingSingleStar = false;

    /** @var array{count: int, label: string, beside_rating?: bool}|null the members who saved it (a heart and the number) */
    private ?array $saves = null;

    /** @var array{count: int, label: string, beside_rating?: true}|null */
    private ?array $clicks = null;

    /** Highlighted sentence, on its own line and in bold; none by default. */
    private ?string $highlight = null;

    private ?string $line = null;

    /** Message quoted on the card (a member's); none by default. */
    private ?string $quote = null;

    /** The quoted message shown in full rather than on one line. */
    private bool $quoteFull = false;

    /** @var array{title: string, date: string|null, text: string}|null */
    private ?array $reply = null;

    /** @var array<string, mixed>|null the icon to the right of the quoted message */
    private ?array $quoteAction = null;

    /** @var array<string, mixed>|null the icon to the right of the answer */
    private ?array $replyAction = null;

    /** A separate line below the subtitle (« Séjour · du 2 au 6 déc. »); `null`: none. */
    private ?string $detail = null;

    /** @var array{count: int, label: string}|null */
    private ?array $views = null;

    private ?string $viewLink = null;

    /** @var array{label: string, panel: array{name: string, record: string}}|null */
    private ?array $ratingPanel = null;

    /** A date (ISO 8601) below the message, on the right (« il y a 2 h »); `null`: none. */
    private ?string $date = null;

    /** A text in place of the date, where the app shows it (« Membre depuis nov. 2026 »); `null`: the date, if any. */
    private ?string $dateText = null;

    /** The number of unread notifications, as a badge to the right of the message; 0: none. */
    private int $unreadCount = 0;

    /** Favorite heart: state and the removal sent by the filled heart; none by default. */
    private ?bool $favoriteActive = null;

    private ?Submission $favoriteRemove = null;

    /** App screen opened by tapping the item (« /offers/12 »); none by default. */
    private ?string $link = null;

    /** The screen opened by tapping the title alone (« /members/3 »); `null`: the title opens the card. */
    private ?string $titleLink = null;

    private ?string $subtitleLink = null;

    /** The number of lines of the subtitle; `null`: in full. */
    private ?int $subtitleLines = null;

    /** The image shown in full (`contain`) rather than filling (`cover`, the default). */
    private ?string $imageFit = null;

    /** The image small, to the left of the text (`side`), rather than above it (the default). */
    private ?string $imageLayout = null;

    private ?string $layout = null;

    private bool $framed = false;

    /** In a review card, the rating as a number after the stars, « (4,5) ». */
    private bool $ratingValueShown = false;

    /** How its title, subtitle and view links open. */
    private string $linkOpensIn = AppScreen::PAGE;

    /** Removal: label, confirmation question and submission (all null without removal). */
    private ?string $deleteLabel = null;

    private ?string $deleteConfirm = null;

    private ?Submission $deleteSubmission = null;

    /** Removal as a cross on the photo, without confirmation (decision 2026-11-27-listes-de-favoris). */
    private bool $deleteOnImage = false;

    private bool $deleteConfirmOnImage = false;

    /** @var array{form: string, record: string}|null the form opened in a panel instead of the confirmation */
    private ?array $deleteForm = null;

    /** @var list<array{label: string, style: string, confirm: string|null, submission: Submission|null, form: array{form: string, record: string}|null, link: string|null, list?: string|null, filter?: array<string, string>}> */
    private array $actions = [];

    /** The action run by tapping the card, shaped like a button (`tap()`); `null`: the card opens `edit` or `link`. */
    private ?array $tap = null;

    /** The list the empty heart opens in a panel, and its already chosen filters (`favorite()`). */
    private ?string $favoriteList = null;

    /** @var array<string, string> */
    private array $favoriteFilter = [];

    /** @var array{label: string, list: string, filter: array<string, string>, link: string|null}|null */
    private ?array $counter = null;

    /** @var list<array{label: string, list: string, filter: array<string, string>, link: string|null}> */
    private array $counters = [];

    /** @var array{label: string, tone: string, on_image?: bool}|null */
    private ?array $tag = null;

    /** @var array{label: string, tone: string}|null A second pill, beside the status (decision 2026-12-05-deux-pastilles). */
    private ?array $secondTag = null;

    /** Le ton d'une carte mise en avant (`success`, …) ; `null` : aucune. */
    private ?string $emphasis = null;

    /** Plain text before the status pill, on its line (« Demande de séjour », decision 2026-12-08-cartes-type-avant-statut). */
    private ?string $tagText = null;

    private function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly ?string $subtitle,
    ) {}

    public static function make(string|int $id, string $title, ?string $subtitle = null): self
    {
        return new self((string) $id, $title, $subtitle);
    }

    /**
     * Photo of the item, above the title and subtitle (decision
     * 2026-11-18-liste-photo-barre-connecte).
     */
    public function image(?string $url): self
    {
        $this->image = filled($url) ? $url : null;

        return $this;
    }

    /**
     * Average rating (1 to 5) and number of ratings, displayed below the subtitle
     * (decision 2026-11-19-contrat-avis-offres). Without a rating (`$count` at 0), nothing.
     */
    public function rating(float|string|null $average, int $count, bool $showCount = false, bool $singleStar = false): self
    {
        // With `$showCount`, the average and the number of ratings after the stars, « 4,8 (12) » (« Mes offres »,
        // decision 2026-12-02-mes-offres-avis-favoris).
        $this->ratingCountShown = $showCount;
        // With `$singleStar`, one star icon instead of five, like the other stat pills (« Mon espace », decision
        // 2026-12-04-note-une-etoile).
        $this->ratingSingleStar = $singleStar;
        $this->ratingCount = $average === null ? 0 : max(0, $count);
        $this->ratingAverage = $this->ratingCount === 0 ? null : round((float) $average, 1);

        return $this;
    }

    /**
     * A highlighted sentence (for an offer: details and price, decision
     * 2026-11-19-item-titre-saisi-details), on its own line and in bold; truncated to
     * `$limit` characters.
     */
    /**
     * In a review card, a grey line right under the offer's title (the title, or the highlight under an author): the
     * entered title under the composed one (decision 2026-12-10-avis-titre-compose).
     */
    public function line(?string $text): self
    {
        $text = trim((string) $text);
        $this->line = $text === '' ? null : $text;

        return $this;
    }

    public function highlight(?string $text, int $limit = 140): self
    {
        $text = $text === null ? '' : trim((string) preg_replace('/\s+/u', ' ', $text));
        $this->highlight = $text === '' ? null : Str::limit($text, $limit, '…');

        return $this;
    }

    /**
     * A message entered by a user, quoted on the card below the subtitle (a
     * member's message with their request); truncated to `$limit` characters. The app shows one line of it, or all of
     * it with `$full` (the reviews, which open nothing: decision 2026-12-29-avis-en-entier).
     */
    public function quote(?string $text, int $limit = 300, bool $full = false): self
    {
        $this->quoteFull = $full;
        $text = $text === null ? '' : trim((string) preg_replace('/\s+/u', ' ', $text));
        $this->quote = $text === '' ? null : Str::limit($text, $limit, '…');

        return $this;
    }

    /**
     * An answer to the quoted message, in full, set back below it: who wrote it,
     * the date below, then its text (contract 2026-12-29-repondre-publiquement-a-un-avis). Only on a review card.
     */
    public function reply(string $title, string $text, ?string $date = null): self
    {
        $this->reply = ['title' => $title, 'date' => $date, 'text' => $text];

        return $this;
    }

    /**
     * An icon to the right of a review card, without a menu (« Signaler », decision 2027-01-01-drapeau-par-texte): it opens
     * the form `$form` bound to `$record`, or the app screen `$link`. Style `primary`: in the main colour, otherwise grey.
     * Without a label, none.
     *
     * @param  array{ios: string, android: string}|null  $icon
     */
    public function quoteAction(?string $label = null, ?array $icon = null, ?string $form = null, ?string $record = null, ?string $link = null, ?string $opensIn = null, string $style = 'default'): self
    {
        $this->quoteAction = $this->describeIcon($label, $style, $icon, $form, $record, $link, $opensIn);

        return $this;
    }

    /**
     * The same, to the right of its answer (`reply()`).
     *
     * @param  array{ios: string, android: string}|null  $icon
     */
    public function replyAction(?string $label = null, ?array $icon = null, ?string $form = null, ?string $record = null, ?string $link = null, ?string $opensIn = null, string $style = 'default'): self
    {
        $this->replyAction = $this->describeIcon($label, $style, $icon, $form, $record, $link, $opensIn);

        return $this;
    }

    /**
     * The same icon, served outside a card (a review read in a panel).
     *
     * @param  array{ios: string, android: string}|null  $icon
     * @return array<string, mixed>|null
     */
    public static function icon(?string $label = null, ?array $icon = null, ?string $form = null, ?string $record = null, ?string $link = null, ?string $opensIn = null, string $style = 'default'): ?array
    {
        $action = self::make('', '')->describeIcon($label, $style, $icon, $form, $record, $link, $opensIn);

        return $action === null ? null : self::serializeAction($action);
    }

    /**
     * @param  array{ios: string, android: string}|null  $icon
     * @return array<string, mixed>|null
     */
    private function describeIcon(?string $label, string $style, ?array $icon, ?string $form, ?string $record, ?string $link, ?string $opensIn): ?array
    {
        return $label === null ? null : [
            ...$this->describeAction($label, $style, null, null, $form, $record, $link, null, null, null),
            ...($opensIn === null ? [] : ['opens_in' => $opensIn]),
            ...($icon === null ? [] : ['icon' => $icon]),
        ];
    }

    /**
     * A heart on the photo (decisions 2026-11-19-contrat-vedette-favoris and 2026-12-01-coeur-retrait-servi): filled if
     * `$active`; the filled heart sends `$remove`; the empty heart opens the list `$list` in a panel, with the filters
     * `$filter` already chosen (decision 2026-12-01-panneau-favoris-servi). Without a call, no heart (guest, their own
     * offer).
     *
     * @param  array<string, string>  $filter
     */
    public function favorite(bool $active, Submission $remove, string $list, array $filter = []): self
    {
        $this->favoriteActive = $active;
        $this->favoriteRemove = $remove;
        $this->favoriteList = $list;
        $this->favoriteFilter = $filter;

        return $this;
    }

    /**
     * Tapping the item opens this app screen (« /offers/12 »), when it does not open a form.
     * With a form (`edit()`) as well, the app offers « Voir » and « Éditer »
     * (decision 2026-11-19-nuit-voir-editer-retirer).
     */
    public function link(?string $path): self
    {
        $this->link = $path;

        return $this;
    }

    /**
     * A separate line, below the subtitle, with its own style (the request type and the dates of a
     * booking, decision 2026-11-22-reservations-ligne-dates); the subtitle stays the one from the home screen.
     */
    public function detail(?string $detail): self
    {
        $this->detail = $detail === '' ? null : $detail;

        return $this;
    }

    /**
     * The number of views, below the subtitle: the app shows an eye followed by the number, `$label` (« 12 vues ») is
     * read by screen readers (decision 2026-11-25-vues-oeil). With `$besideRating`, on the line of the stars, to their
     * right, instead of its own line (« Mes offres », decision 2026-12-02-mes-offres-adresse-vues).
     */
    public function views(int $count, string $label, bool $besideRating = false): self
    {
        $this->views = ['count' => $count, ...ShortCount::served($count), 'label' => $label, ...($besideRating ? ['beside_rating' => true] : [])];

        return $this;
    }

    /**
     * How many members saved it in a list (« Mes offres », decision 2026-12-02-mes-offres-avis-favoris): the app shows a
     * heart followed by the number, next to the views; `$label` (« 5 favoris ») is read by screen readers.
     */
    public function saves(int $count, string $label, bool $besideRating = false): self
    {
        $this->saves = ['count' => $count, ...ShortCount::served($count), 'label' => $label, ...($besideRating ? ['beside_rating' => true] : [])];

        return $this;
    }

    /**
     * How many times its link was followed (« Mes partenaires », decision 2026-12-03-mes-partenaires-clics): the app shows a
     * tapping hand followed by the number, after the views; `$label` (« 3 clics ») is read by screen readers.
     */
    public function clicks(int $count, string $label, bool $besideRating = false): self
    {
        $this->clicks = ['count' => $count, ...ShortCount::served($count), 'label' => $label, ...($besideRating ? ['beside_rating' => true] : [])];

        return $this;
    }

    /**
     * An eye to the right of the stars, which opens `$link` (decision 2026-11-27-reservations-oeil-voir): the app reads it
     * as « Voir ».
     */
    public function viewLink(string $link): self
    {
        $this->viewLink = $link;

        return $this;
    }

    /**
     * The stars open a panel of the app (decision 2026-11-27-action-panneau), titled `$label`: its name and the record it
     * shows (the reviews of an offer, decision 2026-11-27-reservations-oeil-voir).
     */
    public function ratingPanel(string $label, string $panel, string|int $record): self
    {
        $this->ratingPanel = ['label' => $label, 'panel' => ['name' => $panel, 'record' => (string) $record]];

        return $this;
    }

    /**
     * A date, below the quoted message, right-aligned, which the app shows as relative time (the latest notification
     * of a request, decision 2026-11-22-demandes-date-derniere-notification).
     */
    public function date(?string $iso): self
    {
        $this->date = $iso === '' ? null : $iso;

        return $this;
    }

    /**
     * A ready text where the date goes (with an inline avatar, below the name), when the card has no date there
     * (« Membre depuis nov. 2026 », decision 2027-01-01-cartes-avis-membre-depuis). Served alone, without `date`.
     */
    public function dateText(?string $text): self
    {
        $this->dateText = $text === '' ? null : $text;

        return $this;
    }

    /**
     * The number of unread notifications: the app shows it as a badge to the right of the quoted message (decision
     * 2026-11-22-demandes-pastille-nombre-message).
     */
    public function unreadCount(int $count): self
    {
        $this->unreadCount = max(0, $count);

        return $this;
    }

    /**
     * Tapping the title alone opens this app screen (« /members/3 »), the rest of the card keeping its link;
     * the title is then displayed as a link (decision 2026-11-21-demandes-lien-membre).
     */
    public function titleLink(?string $path): self
    {
        $this->titleLink = $path;

        return $this;
    }

    /**
     * Tapping the subtitle alone opens this app screen (the entered title of an offer, « /offers/12 »), the rest of the
     * card keeping its link; the subtitle is then displayed as a link (decision 2026-11-22-reservations-lien-offre).
     */
    public function subtitleLink(?string $path): self
    {
        $this->subtitleLink = $path;

        return $this;
    }

    /**
     * The image shown in full, centered in its slot, rather than filling it and cropped: for a logo (decision
     * 2026-11-24-mes-partenaires-logo-entier); without a call, it fills like a photo.
     */
    public function imageContain(): self
    {
        $this->imageFit = 'contain';

        return $this;
    }

    /**
     * The layout of a review, as on an offer's page (decision 2026-11-25-liste-avis-generique): the title
     * (the first name), then the rating stars and the separate line (the date, formatted by the server) separated by a
     * dot, then the subtitle (the comment).
     */
    /** How its title, subtitle and view links open: `page` (by default) or `sheet` (contract 2026-12-19-ouverture-servie-partout). */
    public function linkOpensIn(string $opensIn): self
    {
        $this->linkOpensIn = $opensIn;

        return $this;
    }

    public function reviewLayout(bool $framed = false): self
    {
        $this->layout = 'review';
        // In a card, with its frame, like the other cards (« Vos avis », « Avis sur vous », decision
        // 2026-12-10-avis-en-cartes); by default a line between reviews, as on an offer's page.
        $this->framed = $framed;
        // Always the rating as a number after the stars, framed or not, on an offer's page too (« mettre toujours la
        // note », decision 2026-12-19-avis-note-toujours).
        $this->ratingValueShown = true;

        return $this;
    }

    /**
     * The image small, in full, to the left of the text, like the « Partenaires » page; the status above the title
     * (« Mes partenaires », decision 2026-11-24-mes-partenaires-comme-partenaires); without a call, above the text.
     */
    /**
     * A person, like the profile: their photo, round, on the left; without a photo, their initials in a circle
     * (decision 2026-12-05-membres-initiales).
     */
    public function avatar(?string $url, string $initials, bool $inline = false): self
    {
        $this->image = $url;
        $this->initials = $initials;
        // `$inline`: small, before the name, the date at the end of that row (a « Messages » card, decision
        // 2026-12-09-cartes-messages-avatar).
        $this->imageLayout = $inline ? 'avatar_inline' : 'avatar';

        return $this;
    }

    public function imageSide(): self
    {
        $this->imageFit = 'contain';
        $this->imageLayout = 'side';

        return $this;
    }

    /**
     * The subtitle cut to `$lines` lines, the rest as « … » (a partner's description, decision
     * 2026-11-24-mes-partenaires-cartes); without a call, in full.
     */
    public function subtitleLines(int $lines): self
    {
        $this->subtitleLines = $lines;

        return $this;
    }

    /**
     * Tapping the item opens the form `$form` bound to this record.
     */
    public function edit(string $form, string|int|null $record = null): self
    {
        $this->edit = ['form' => $form, 'record' => (string) ($record ?? $this->id)];

        return $this;
    }

    /**
     * A button on the card (decision 2026-11-19-contrat-reservations-logements-profil):
     * it sends `$submission` (after `$confirm`, if any), opens the
     * form `$form` bound to `$record`, or opens the app screen `$link`
     * (« /offers/12/calendar »). Style: `primary`, `destructive` or `default`. With
     * `$filter`, the screen `$link` opens with these filters already chosen, stored under the name
     * `$list` (« notifications »), like a counter (decision 2026-11-21-lien-notifications). With `$icon` (per platform),
     * a text link with that icon rather than a bordered button, red when `destructive` (« Annuler l'invitation », decision
     * 2026-12-13-annuler-invitation-sur-la-carte).
     *
     * @param  array<string, string>|null  $filter
     * @param  array{ios: string, android: string}|null  $icon
     */
    public function action(string $label, string $style = 'default', ?string $confirm = null, ?Submission $submission = null, ?string $form = null, string|int|null $record = null, ?string $link = null, ?array $filter = null, ?string $list = null, ?string $panel = null, ?string $opensIn = null, ?array $icon = null): self
    {
        // `$opensIn` with `$form`: `sheet`, the form opens in a panel at the height it serves (the calendar's cards,
        // decision 2026-12-07-calendrier-boutons-en-panneau).
        $this->actions[] = [
            ...$this->describeAction($label, $style, $confirm, $submission, $form, $record, $link, $filter, $list, $panel),
            ...($opensIn === null ? [] : ['opens_in' => $opensIn]),
            ...($icon === null ? [] : ['icon' => $icon]),
        ];

        return $this;
    }

    /**
     * Tapping the card runs this action instead of opening `edit` or `link` (decision 2026-12-01-panneau-favoris-servi):
     * it sends `$submission` (after `$confirm`, if any), opens the form `$form` bound to `$record`, the app screen
     * `$link` or the panel `$panel`, like a button of the card (`action()`). `$label` names it for screen readers.
     *
     * @param  array<string, string>|null  $filter
     */
    public function tap(string $label, ?string $confirm = null, ?Submission $submission = null, ?string $form = null, string|int|null $record = null, ?string $link = null, ?array $filter = null, ?string $list = null, ?string $panel = null, ?string $opensIn = null, ?string $subtitle = null): self
    {
        // `$opensIn` with `$form`: `sheet`, the form opens in a panel, like a button of the card (an invitation received,
        // decision 2026-12-14-invitations-recues-liste).
        // `$subtitle` with `$panel`: under its title, the panel's subtitle (the offer of a review, decision
        // 2026-12-18-avis-cartes-sous-titre-du-panneau).
        $this->tap = [...$this->describeAction($label, 'default', $confirm, $submission, $form, $record, $link, $filter, $list, $panel), ...($opensIn === null ? [] : ['opens_in' => $opensIn]), ...($subtitle === null || $subtitle === '' ? [] : ['subtitle' => $subtitle])];

        return $this;
    }

    /**
     * @param  array<string, string>|null  $filter
     * @return array<string, mixed>
     */
    private function describeAction(string $label, string $style, ?string $confirm, ?Submission $submission, ?string $form, string|int|null $record, ?string $link, ?array $filter, ?string $list, ?string $panel): array
    {
        return [
            'label' => $label,
            'style' => $style,
            'confirm' => $confirm,
            'submission' => $submission,
            'form' => $form === null ? null : ['form' => $form, 'record' => (string) ($record ?? $this->id)],
            'link' => $link,
            ...($filter === null ? [] : ['list' => $list, 'filter' => $filter]),
            // A panel the app opens over the list, titled by the label (decision 2026-11-27-action-panneau): its name,
            // known to the app (`partner.statistics`), and the record it shows.
            ...($panel === null ? [] : ['panel' => ['name' => $panel, 'record' => (string) ($record ?? $this->id)]]),
        ];
    }

    /**
     * An action as the app receives it: the submission described.
     *
     * @param  array<string, mixed>  $action
     * @return array<string, mixed>
     */
    private static function serializeAction(array $action): array
    {
        return [
            'label' => $action['label'],
            'style' => $action['style'],
            'confirm' => $action['confirm'],
            'submission' => $action['submission']?->toArray(),
            'form' => $action['form'],
            'link' => $action['link'],
            // The already chosen filters of the opened screen, if it has any (decision 2026-11-21-lien-notifications).
            ...(isset($action['filter']) ? ['list' => $action['list'], 'filter' => $action['filter']] : []),
            ...(isset($action['panel']) ? ['panel' => $action['panel']] : []),
            ...(isset($action['opens_in']) ? ['opens_in' => $action['opens_in']] : []),
            ...(isset($action['subtitle']) ? ['subtitle' => $action['subtitle']] : []),
            ...(isset($action['icon']) ? ['icon' => $action['icon']] : []),
        ];
    }

    /**
     * A second pill beside the status, above the title (the display of an offer or a partner, decision
     * 2026-12-05-deux-pastilles).
     */
    /** Plain text on the status line, before its pill (« Demande de séjour ») ; `null`: none. */
    public function tagText(?string $text): self
    {
        $this->tagText = $text === null || $text === '' ? null : $text;

        return $this;
    }

    /**
     * Mettre la carte en avant : sa bordure et un fond léger du ton `$tone` (`success`, `warning`, `danger`, `neutral`),
     * comme une pastille (le pack gratuit de « Tarifs », décision 2026-12-14-carte-mise-en-avant).
     */
    public function emphasis(string $tone = 'success'): self
    {
        $this->emphasis = $tone;

        return $this;
    }

    public function secondTag(string $label, string $tone = 'neutral'): self
    {
        $this->secondTag = ['label' => $label, 'tone' => $tone];

        return $this;
    }

    /**
     * A colored badge on the card (a status: « En attente », « Acceptée »),
     * decision 2026-11-19-contrat-reservations-logements-profil. Tone: `warning`
     * (orange), `success` (green), `danger` (red) or `neutral` (grey).
     */
    public function tag(string $label, string $tone = 'neutral', bool $onImage = false): self
    {
        // `$onImage`: on the photo, top right, in place of the favorite heart (decision
        // 2026-11-21-statut-a-la-place-du-coeur).
        $this->tag = ['label' => $label, 'tone' => $tone, ...($onImage ? ['on_image' => true] : [])];

        return $this;
    }

    /**
     * The status badge set by `tag()`, on the right of the title and subtitle, vertically centred on them, rather than
     * on its own line above the title (the calendar's cards, decision 2026-12-07-calendrier-statut-a-droite). No effect
     * without a badge.
     */
    public function tagRight(): self
    {
        if ($this->tag !== null) {
            $this->tag['position'] = 'right';
        }

        return $this;
    }

    /**
     * The status badge set by `tag()`, at the bottom of the text, under its last line, rather than on its own line above
     * the title (the « Administrateur » badge of a partner's member, decision 2026-12-14-pastille-administrateur-en-bas).
     * No effect without a badge.
     */
    public function tagBottom(): self
    {
        if ($this->tag !== null) {
            $this->tag['position'] = 'bottom';
        }

        return $this;
    }

    /**
     * The status badge set by `tag()`, next to a side image (`imageSide()`), right above the title in the text column,
     * rather than on its own line above the image and the text (« Mes partenaires », decision
     * 2026-12-16-mes-partenaires-pastille-avant-le-nom). No effect without a badge.
     */
    public function tagAbove(): self
    {
        if ($this->tag !== null) {
            $this->tag['position'] = 'above';
        }

        return $this;
    }

    /**
     * The status badge set by `tag()`, floating at the top right of the card rather than on its own line above the title
     * (the « Administrateur » badge of a partner's member, decision 2026-12-13-pastille-en-haut-a-droite). No effect
     * without a badge.
     */
    public function tagTopRight(): self
    {
        if ($this->tag !== null) {
            $this->tag['position'] = 'top_right';
        }

        return $this;
    }

    /**
     * The status badge set by `tag(onImage: true)`, at the top left of the photo rather than the top right, which then
     * holds the unread badge (« Mes réservations », decision 2026-12-12-statut-a-gauche-non-lus-a-droite). No effect
     * without a badge.
     */
    public function tagLeft(): self
    {
        if ($this->tag !== null) {
            $this->tag['position'] = 'left';
        }

        return $this;
    }

    /**
     * A counter on the card (« 2 demandes en attente ») that opens the list `$list`
     * with these filters already chosen; nothing without a counter. With `$link`, it opens this
     * app screen (« /notifications ») and `$list` names its filters. With `$tone`
     * (`warning`, `success`, `danger`, `neutral`), a badge of that color, below the
     * title (decision 2026-11-21-pastille-demandes-en-attente), on the photo in place of the status when there is one ;
     * with `$atBottom`, at the bottom of the card with the other counters instead, so the status stays on the photo
     * (« Mes offres », decision 2026-12-02-demandes-en-bas-de-carte).
     *
     * @param  array<string, string>  $filter
     */
    /** Removes the counters set so far (the calendar's cards with buttons, decision 2026-12-12-calendrier-pastilles-sans-boutons). */
    public function clearCounters(): self
    {
        $this->counters = [];
        $this->counter = null;

        return $this;
    }

    public function counter(string $label, string $list, array $filter = [], ?string $link = null, ?string $tone = null, bool $atBottom = false): self
    {
        // Several counters possible, in call order (`counters`); `counter` stays the first one,
        // for an app that only knows one (decision 2026-11-21-compteur-non-lues).
        $this->counters[] = ['label' => $label, 'list' => $list, 'filter' => $filter, 'link' => $link, ...($tone === null ? [] : ['tone' => $tone]), ...($atBottom ? ['at_bottom' => true] : [])];
        $this->counter ??= $this->counters[0];

        return $this;
    }

    /**
     * Removal button: label, confirmation question, and submission; with `$onImage`, a cross on the photo instead.
     */
    public function delete(string $label, string $confirm, Submission $submission, bool $onImage = false, bool $confirmOnImage = false, ?string $form = null, ?string $record = null): self
    {
        // `$form` : un formulaire servi, ouvert en panneau à la place de la confirmation (retirer une offre d'un pack,
        // « faire un formulaire pour retirer une offre du pack ») ; `$confirm` et `$submission` restent pour une app qui ne
        // le connaît pas.
        $this->deleteForm = $form === null ? null : ['form' => $form, 'record' => (string) $record];
        $this->deleteLabel = $label;
        $this->deleteConfirm = $confirm;
        $this->deleteSubmission = $submission;
        // `$onImage`: a cross on the photo, top right, which removes at once (« Récemment consultés », decision
        // 2026-11-27-listes-de-favoris) ; with `$confirmOnImage`, after `$confirm` (removing an offer from a pack, decision
        // 2026-12-14-mes-packs).
        $this->deleteOnImage = $onImage;
        $this->deleteConfirmOnImage = $onImage && $confirmOnImage;

        return $this;
    }

    /**
     * @return array{id: string, title: string, subtitle: string|null, image: string|null, rating: array{average: float, count: int}|null, highlight: string|null, favorite: array{active: bool, remove: array<string, mixed>, list: string|null, filter: array<string, string>}|null, link: string|null, edit: array{form: string, record: string}|null, delete: array{label: string, confirm: string, method: string, endpoint: string, destructive: bool, success: array{action: string, message: string}}|null}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            /** Separate line below the subtitle; absent: none. */
            ...($this->detail === null ? [] : ['detail' => $this->detail]),
            /** The views: an eye followed by the number; `label` for screen readers; absent: nothing. */
            ...($this->views === null ? [] : ['views' => $this->views]),
            /** An eye to the right of the stars, which opens this app screen; absent: none. */
            ...($this->viewLink === null ? [] : ['view_link' => $this->viewLink]),
            /** The stars open this panel, titled `label`; absent: the stars open nothing. */
            ...($this->ratingPanel === null ? [] : ['rating_panel' => $this->ratingPanel]),
            /** ISO 8601 date below the message, on the right; absent: none. */
            ...($this->date === null ? [] : ['date' => $this->date, 'date_text' => DisplayTime::relative($this->date)]),
            ...($this->dateText === null ? [] : ['date_text' => $this->dateText]),
            /** Unread notifications, as a badge to the right of the message; absent: none. */
            ...($this->unreadCount > 0 ? ['unread_count' => $this->unreadCount] : []),
            'image' => $this->image,
            /** Average rating (1 to 5, to one decimal) and number of ratings; `null` without a rating. */
            'rating' => $this->ratingAverage === null ? null : ['average' => $this->ratingAverage, 'count' => $this->ratingCount, ...ShortCount::served($this->ratingCount), ...($this->ratingCountShown ? ['show_count' => true] : []), ...($this->ratingSingleStar ? ['single_star' => true] : []), ...($this->ratingValueShown ? ['show_value' => true] : [])],
            /** The members who saved it: a heart and the number, next to the views (decision 2026-12-02-mes-offres-avis-favoris); absent: none. */
            ...($this->saves === null ? [] : ['saves' => $this->saves]),
            ...($this->clicks === null ? [] : ['clicks' => $this->clicks]),
            /** Highlighted sentence, displayed in bold on its own line; `null` without. */
            'highlight' => $this->highlight,
            /** Message quoted on the card, below the subtitle; `null` without. */
            'quote' => $this->quote,
            /** `true`: the whole quoted message, not just one line; absent otherwise. */
            ...($this->quoteFull ? ['quote_full' => true] : []),
            /** The answer below the quoted message (`title`, `text`); absent: none. */
            ...($this->quoteAction === null ? [] : ['quote_action' => self::serializeAction($this->quoteAction)]),
            ...($this->reply === null ? [] : ['reply' => [...$this->reply, ...($this->replyAction === null ? [] : ['action' => self::serializeAction($this->replyAction)])]]),
            /** Favorite heart: filled if `active`; `remove` is sent by the filled heart, `list` opened by the empty one; `null`: no heart. */
            'favorite' => $this->favoriteRemove === null ? null : [
                'active' => (bool) $this->favoriteActive,
                // The removal sent by the filled heart (decision 2026-12-01-coeur-retrait-servi).
                'remove' => $this->favoriteRemove->toArray(),
                // The list the empty heart opens in a panel, and its filters (decision 2026-12-01-panneau-favoris-servi).
                'list' => $this->favoriteList,
                'filter' => $this->favoriteFilter,
            ],
            /** App screen opened by tapping the item; `null`: none. */
            'link' => $this->link,
            /** Screen opened by tapping the title alone; absent: the title opens the card. */
            ...($this->titleLink === null ? [] : ['title_link' => $this->titleLink]),
            ...($this->subtitleLink === null ? [] : ['subtitle_link' => $this->subtitleLink]),
            // How its title, subtitle and view links open (contract 2026-12-19-ouverture-servie-partout): as a page, as before.
            ...($this->titleLink === null && $this->subtitleLink === null && $this->viewLink === null ? [] : ['link_opens_in' => $this->linkOpensIn]),
            ...($this->subtitleLines === null ? [] : ['subtitle_lines' => $this->subtitleLines]),
            ...($this->imageFit === null ? [] : ['image_fit' => $this->imageFit]),
            ...($this->imageLayout === null ? [] : ['image_layout' => $this->imageLayout]),
            ...($this->initials === null ? [] : ['initials' => $this->initials]),
            ...($this->layout === null ? [] : ['layout' => $this->layout]),
            /** A review in a card, with its frame; absent: a line between reviews. */
            ...($this->framed ? ['framed' => true] : []),
            ...($this->line === null ? [] : ['line' => $this->line]),
            'edit' => $this->edit,
            /** Card buttons: label, style, confirmation, and a submission, a form to open (bound to `record`) or an app screen (`link`). */
            'actions' => array_map(self::serializeAction(...), $this->actions),
            /** The action run by tapping the card, shaped like a button; absent: the card opens `edit` or `link`. */
            ...($this->tap === null ? [] : ['tap' => self::serializeAction($this->tap)]),
            /** Colored badge (a status): label and tone (`warning`, `success`, `danger`, `neutral`); `null`: none. */
            'tag' => $this->tag,
            'second_tag' => $this->secondTag,
            /** A highlighted card: its border and a light background in this tone; absent: none. */
            ...($this->emphasis === null ? [] : ['emphasis' => $this->emphasis]),
            /** Plain text before the status pill, on its line ; absent: none. */
            ...($this->tagText === null ? [] : ['tag_text' => $this->tagText]),
            /** Card counter: its label, the list it opens (or the `link` screen) and the already chosen filters; `null`: none. */
            'counter' => $this->counter,
            'counters' => $this->counters,
            'delete' => $this->deleteSubmission === null ? null : [
                'label' => (string) $this->deleteLabel,
                'confirm' => (string) $this->deleteConfirm,
                ...$this->deleteSubmission->toArray(),
                ...($this->deleteOnImage ? ['on_image' => true] : []),
                ...($this->deleteConfirmOnImage ? ['confirm_on_image' => true] : []),
                /** A served form opened in a panel instead of the confirmation (`form`, `record`); absent: the confirmation. */
                ...($this->deleteForm === null ? [] : ['form' => $this->deleteForm]),
            ],
        ];
    }
}
