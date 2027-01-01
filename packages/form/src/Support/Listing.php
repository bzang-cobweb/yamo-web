<?php

namespace Bza\Form\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use TypeError;
use UnexpectedValueException;

/**
 * A list described by the server, which the app displays without knowing it in advance
 * (decision 2026-11-18-adresses-liste-generique): title, text when it is
 * empty, items, and a create button that opens a form. Each item can
 * open in a form and be removed.
 *
 * Items are served in pages, tracked by a cursor (decision
 * 2026-11-18-contrat-liste-infinie-role-admin): a list declares its query
 * (`query()`, in a stable order) and how a record is formatted
 * (`item()`); pagination is done here. A list can make itself searchable
 * (decision 2026-11-18-recherche-dans-la-liste): `searchPlaceholder()` and
 * `search()`.
 *
 * `List` being a PHP reserved word, the class is named `Listing`. Each list
 * is declared in the module that owns it and added to the registry
 * (`ListingRegistry::register()`).
 */
abstract class Listing
{
    public function __construct(protected ?Authenticatable $user = null) {}

    /**
     * Public name of the list, used in the URL (`/api/v1/lists/{name}`).
     */
    abstract public static function name(): string;

    /**
     * The app screen of the list named `$name` (« /lists/offer.mine »), the only place that writes this path (decision
     * 2026-12-04-chemin-lists; the app still opens the former `/profile/lists/…` of links already sent).
     */
    final public static function linkTo(string $name): string
    {
        return '/lists/'.$name;
    }

    /** The app screen of this list (« /lists/offer.mine »). */
    final public static function link(): string
    {
        return self::linkTo(static::name());
    }

    /**
     * The name, from an instance (serialization).
     */
    final public function key(): string
    {
        return static::name();
    }

    /**
     * Screen title, translated.
     */
    abstract public function title(): string;

    /**
     * The records of the list, in display order. The order must
     * end with a unique column (the `id`): that is what the cursor follows.
     *
     * @return Builder<covariant Model>|Relation<covariant Model, covariant Model, mixed>
     */
    abstract public function query(): Builder|Relation;

    /**
     * A record, formatted for the app.
     */
    abstract public function item(Model $record): ListItem;

    /**
     * Number of items per page.
     */
    public function perPage(): int
    {
        return 20;
    }

    /**
     * A page of items: the first one without a cursor, otherwise the one following the
     * cursor. A cursor that is unreadable or does not match the order of the
     * list serves the first page.
     *
     * @param  array<string, mixed>  $filters  validated filters (`validFilters()`)
     * @return CursorPaginator<int, Model>
     */
    final public function page(?string $cursor = null, ?string $search = null, array $filters = []): CursorPaginator
    {
        // Cursor name absent from any request: only `$cursor` counts.
        $name = 'listing_cursor';

        try {
            $page = $this->filtered($search, $filters)->cursorPaginate($this->perPage(), ['*'], $name, Cursor::fromEncoded($cursor));
        } catch (UnexpectedValueException|TypeError) {
            $page = $this->filtered($search, $filters)->cursorPaginate($this->perPage(), ['*'], $name);
        }
        $this->served($page->getCollection());

        return $page;
    }

    /**
     * The records of a page served to the app: nothing by default. A list counts there what it displays (the views
     * of partners, decision 2026-11-25-compteurs-partenaires).
     *
     * @param  Collection<int, Model>  $records
     */
    protected function served(Collection $records): void {}

    /**
     * Where the app reports the cards that appeared on screen (`endpoint`, `zone`), which then count a view (decision
     * 2026-12-20-vues-reelles); `null`: nothing reported.
     *
     * @return array{endpoint: string, zone: string}|null
     */
    public function seen(): ?array
    {
        return null;
    }

    /**
     * The filters offered by the list, as fields (decision
     * 2026-11-19-contrat-filtres-vitrine); none by default. Received values
     * go through `validFilters()` before `applyFilters()`.
     *
     * @return list<Field>
     */
    public function filters(): array
    {
        return [];
    }

    /**
     * The filters as served with the list, knowing the validated filters already chosen (a slider's bounds that follow
     * them, decision 2026-12-06-prix-max-selon-filtres); `filters()` by default. Validation keeps using `filters()`.
     *
     * @param  array<string, mixed>  $filters  validated filters
     * @return list<Field>
     */
    public function filtersFor(array $filters): array
    {
        return $this->filters();
    }

    /**
     * Restricts `$query` to the filter values (already validated, never empty). No
     * effect by default.
     *
     * @param  Builder<covariant Model>  $query
     * @param  array<string, mixed>  $filters
     */
    protected function applyFilters(Builder $query, array $filters): void {}

    /**
     * The received filters (`?filter[city]=Douala`) the list knows, non-empty and
     * valid according to their field; an unknown, empty or invalid filter is ignored. A
     * required filter that was not sent takes its default value.
     *
     * @param  array<array-key, mixed>  $raw
     * @return array<string, mixed>
     */
    final public function validFilters(array $raw): array
    {
        $fields = $this->filters();
        // A required filter that was not sent gets its default value: the region of the search (decision
        // 2026-11-25-region-obligatoire-recherche).
        $data = $raw;
        foreach ($fields as $field) {
            $value = $data[$field->name] ?? null;
            if (($value === null || $value === '' || $value === []) && $field->isRequired()) {
                $data[$field->name] = $field->defaultValue();
            }
        }

        $valid = [];
        foreach ($fields as $field) {
            $value = $data[$field->name] ?? null;
            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            // A dependent list is checked against its parent (the city within the chosen region, decision
            // 2026-11-25-ville-selon-region); with no parent chosen, any option of the list is accepted.
            $parent = $field->parentField();
            $check = $parent !== null && blank($data[$parent] ?? null) ? (clone $field)->dependsOn(null) : $field;
            // Hidden by its condition (the city with no region chosen): ignored. Visibility is checked here, chips
            // included, which the `exclude_unless` rule cannot read (decision 2026-11-26-region-ville-en-puces).
            if (! $check->isVisibleFor($data)) {
                continue;
            }
            if (Validator::make([...$data, $field->name => $value], $check->withoutVisibility()->validationRules())->passes()) {
                $valid[$field->name] = $value;
            }
        }

        return $valid;
    }

    /**
     * Records pinned at the top of the first page, outside pagination (the
     * featured offers, decision 2026-11-19-contrat-vedette-favoris); none by
     * default. `query()` must exclude them, so they do not come back further on.
     * Few of them: at most `pinnedLimit()`.
     *
     * @return Builder<covariant Model>|null
     */
    protected function pinned(): ?Builder
    {
        return null;
    }

    public function pinnedLimit(): int
    {
        return 20;
    }

    /**
     * The pinned records to display: on the first page only, restricted to the search.
     *
     * @param  array<string, mixed>  $filters  validated filters (`validFilters()`)
     * @return list<Model>
     */
    final public function pinnedItems(?string $cursor = null, ?string $search = null, array $filters = []): array
    {
        $query = $this->pinned();

        if ($query === null || filled($cursor)) {
            return [];
        }

        $term = Str::squish((string) $search);
        if ($term !== '' && $this->searchPlaceholder() !== null) {
            $query->where(fn (Builder $group) => $this->search($group, $term));
        }
        if ($filters !== []) {
            $query->where(fn (Builder $group) => $this->applyFilters($group, $filters));
        }

        $records = $query->limit($this->pinnedLimit())->get();
        $this->served($records);

        return $records->all();
    }

    /**
     * Placeholder text of the search field, translated. A list that provides one is
     * searchable and must define `search()`; none by default.
     */
    public function searchPlaceholder(): ?string
    {
        return null;
    }

    /**
     * Restricts `$query` to the records matching `$term` (already
     * cleaned, never empty). No effect by default.
     *
     * @param  Builder<covariant Model>  $query
     */
    protected function search(Builder $query, string $term): void {}

    /**
     * Adds to `$query`, with "or", one condition per column: the column
     * contains `$term`, case-insensitive, `%` and `_` matched literally.
     *
     * @param  Builder<covariant Model>  $query
     * @param  list<string>  $columns
     */
    final protected function orWhereContains(Builder $query, array $columns, string $term): void
    {
        ContainsSearch::orWhere($query, $columns, $term);
    }

    /**
     * The query of the list, restricted to the search if the list is
     * searchable and the search is not empty.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<covariant Model>|Relation<covariant Model, covariant Model, mixed>
     */
    private function filtered(?string $search, array $filters = []): Builder|Relation
    {
        $query = $this->query();
        $term = Str::squish((string) $search);
        $builder = $query instanceof Relation ? $query->getQuery() : $query;

        if ($term !== '' && $this->searchPlaceholder() !== null) {
            $builder->where(fn (Builder $group) => $this->search($group, $term));
        }
        if ($filters !== []) {
            $builder->where(fn (Builder $group) => $this->applyFilters($group, $filters));
        }
        $this->constrain($builder, $filters);

        return $query;
    }

    /**
     * A restriction always applied, whether filters are chosen or not (the reviews of a single offer, none without
     * an offer: decision 2026-11-25-liste-avis-generique). Nothing by default.
     *
     * @param  Builder<covariant Model>  $query
     * @param  array<string, mixed>  $filters
     */
    protected function constrain(Builder $query, array $filters): void {}

    /**
     * Text displayed when the list is empty, translated; none by default.
     */
    public function emptyText(): ?string
    {
        return null;
    }

    /**
     * An empty list with an empty text: its heading is hidden, the text says it once (decision
     * 2026-12-11-liste-vide-sans-doublon). `false` for a heading that is not a count (the name of what the list is
     * about), kept even when empty.
     */
    public function hidesHeadingWhenEmpty(): bool
    {
        return true;
    }

    /**
     * Create button: its label and the form it opens; none by
     * default (read-only list).
     *
     * @return array{label: string, form: string}|null
     */
    public function create(): ?array
    {
        return null;
    }

    /**
     * The create link for these filters (`create()` by default): with `record`, its form is bound to it and opens in a
     * panel, with `icon` (per platform) drawn before the label (« Inviter un membre » in a partner's pending invitations,
     * decision 2026-12-14-inviter-sous-la-recherche).
     *
     * @param  array<string, mixed>  $filters
     * @return array{label: string, form: string, record?: string, icon?: array{ios: string, android: string}}|null
     */
    public function createFor(array $filters): ?array
    {
        return $this->create();
    }

    /**
     * A link under the search field, in the place of the create link, that opens an app screen (`link`: « Invitations
     * en attente » in « Mes partenaires », decision 2026-12-05-lien-sous-la-recherche); with an `icon` (per platform)
     * and a `count`, drawn like « Filtres » with the number in a badge (decision 2026-12-05-lien-invitations-icone-badge);
     * none by default. With `list` and `filter`, the app opens that list with these filters already chosen (the pending
     * invitations of a partner, decision 2026-12-13-membres-invitations-en-attente); with `opens_in: sheet`, that list in a
     * panel over this one (decision 2026-12-17-invitations-en-panneau).
     *
     * @param  array<string, mixed>  $filters
     * @return array{label: string, link: string, icon?: array{ios: string, android: string}, count?: int, list?: string, filter?: array<string, string>, opens_in?: string}|null
     */
    public function topLinkFor(array $filters): ?array
    {
        return null;
    }

    /**
     * The button of the fixed bar at the bottom of the list (decision
     * 2026-11-19-contrat-reservations-logements-profil): its label, and the
     * form it opens or the app screen (`/`); none by default.
     *
     * @return array{label: string, form: string|null, link: string|null}|null
     */
    public function footer(): ?array
    {
        return null;
    }

    /**
     * The button of the fixed bar at the bottom according to the chosen filters, with the record its form is bound to
     * (`record`: « Créer une liste » for the offer of the filters, decision 2026-12-01-panneau-favoris-servi);
     * `footer()` by default.
     *
     * @param  array<string, mixed>  $filters  validated filters
     * @return array{label: string, form: string|null, link: string|null, record?: string}|null
     */
    public function footerFor(array $filters): ?array
    {
        return $this->footer();
    }

    /**
     * Opened in a panel, the panel takes the height of the list (a few cards), up to its maximum height; `false` (the
     * default): its maximum height (decision 2026-12-01-panneau-hauteur-servie).
     */
    public function fitsContent(): bool
    {
        return false;
    }

    /**
     * The cross that closes the panel showing the list; `false`: no cross (the panel still closes by tapping beside
     * it), decision 2026-12-01-sans-croix-servi. `true` by default.
     */
    public function closable(): bool
    {
        return true;
    }

    /**
     * The tabs of a bar fixed at the bottom of the list's screen, switching on the spot between this list and related
     * views (« Mes offres » and the notifications of my offers, decision 2026-12-02-barre-mes-offres): each tab's label,
     * icon (`ios` symbol, `android` material name), and target, a served list (`list`) or an app screen known by name
     * (`screen`: `notifications`), with its filters already chosen (`filter`), and `dot`: something unread there (a dot on
     * the icon, decision 2026-12-02-pastille-barre-mes-offres); none by default.
     *
     * @param  array<string, mixed>  $filters  validated filters
     * @return list<array{key: string, label: string, icon: array{ios: string, android: string}, list?: string, screen?: string, filter: array<string, string>, dot?: bool}>
     */
    public function sectionTabsFor(array $filters): array
    {
        return [];
    }

    /**
     * The actions of each card (View, Edit, its buttons, Remove) grouped in an « Actions »
     * dropdown menu (decision 2026-11-21-actions-en-menu); off by default.
     */
    public function actionsMenu(): bool
    {
        return false;
    }

    /**
     * The number of cards per row according to the chosen filters (« Récemment consultés », two per row: decision
     * 2026-11-27-listes-de-favoris); 1 by default.
     *
     * @param  array<string, mixed>  $filters  validated filters
     */
    public function columnsFor(array $filters): int
    {
        return 1;
    }

    /**
     * The actions of the « ⋮ » menu in the top bar of the list's screen, according to the chosen filters (« Renommer »,
     * « Supprimer » a wishlist: decision 2026-11-27-listes-de-favoris), shaped like the buttons of a card
     * (`ListItem::action()`); none by default.
     *
     * @param  array<string, mixed>  $filters  validated filters
     * @return list<array{label: string, style: string, confirm: string|null, submission: Submission|null, form: array{form: string, record: string}|null, link?: string|null}>
     */
    public function headerActionsFor(array $filters): array
    {
        return [];
    }

    /**
     * An icon in the top bar, left of the « ⋮ » menu (the « + » of « Mes packs », decision 2026-12-19-mes-packs-icone-plus):
     * `key`, `label` (accessibility), `icon` (`ios`, `android`), and what it does, shaped like a served action (`form`
     * with `opens_in`, `link`, `list`…); `null` by default: none.
     *
     * @param  array<string, mixed>  $filters  validated filters
     * @return array<string, mixed>|null
     */
    public function barActionFor(array $filters): ?array
    {
        return null;
    }

    /**
     * An action of the top bar menu (`headerActionsFor()`): it opens the form `$form` bound to `$record` in a panel,
     * sends `$submission` after `$confirm`, opens the app screen `$link` (a form's page, `/forms/offer.offer`:
     * « Ajouter » of « Mes offres », decision 2026-12-02-mes-offres-ajouter-en-menu), or opens the served list `$list`
     * in a panel, with `$filter` already chosen (« Tarifs », decision 2026-12-04-tarifs-en-panneau). Style: `primary`,
     * `destructive` or `default`.
     *
     * @param  array<string, string>  $filter
     *                                         `$opensIn`: `page` opens the form of `$link` on a real page, with its back arrow, instead of its modal (« Ajouter »,
     *                                         decision 2026-12-19-routes-forms-et-pages).
     * @return array{label: string, style: string, confirm: string|null, submission: Submission|null, form: array{form: string, record: string}|null, link: string|null, list?: string, filter?: array<string, string>, opens_in?: string}
     */
    final protected function headerAction(string $label, string $style = 'default', ?string $confirm = null, ?Submission $submission = null, ?string $form = null, string|int|null $record = null, ?string $link = null, ?string $list = null, array $filter = [], ?string $opensIn = null): array
    {
        return [
            'label' => $label,
            'style' => $style,
            'confirm' => $confirm,
            'submission' => $submission,
            'form' => $form === null ? null : ['form' => $form, 'record' => (string) $record],
            'link' => $link,
            ...($list === null ? [] : ['list' => $list, 'filter' => $filter]),
            ...($opensIn === null ? [] : ['opens_in' => $opensIn]),
        ];
    }

    /**
     * Under the title, in the top bar, according to the chosen filters (the price per month of a pack, decision
     * 2026-12-14-pack-sous-titre-barre); `null` by default: none.
     *
     * @param  array<string, mixed>  $filters  validated filters
     */
    public function subtitleFor(array $filters): ?string
    {
        return null;
    }

    /**
     * Under « Filters » in the filters panel: the list's own title for a list only signed-in accounts see (« Mes
     * réservations »), nothing for a public list (decision 2026-12-18-filtres-sous-titre-liste).
     *
     * @param  array<array-key, mixed>  $filters
     */
    public function filtersSubtitleFor(array $filters): ?string
    {
        return $this->canBeViewedBy(null) ? null : $this->titleFor($filters);
    }

    /**
     * The title according to the chosen filters (« Demandes · Studio meublé »); the default
     * title by default.
     *
     * @param  array<string, mixed>  $filters  validated filters
     */
    public function titleFor(array $filters): string
    {
        return $this->title();
    }

    /**
     * Above the search, what the list is about, shown even when it is empty (a pack: its name, its lines, its status tag,
     * decision 2026-12-15-page-pack-infos-en-tete): `title`, `subtitle` (one line each), `tag` and `align`; `null` by
     * default: none.
     *
     * @param  array<string, mixed>  $filters  validated filters
     * @return array{title: string|null, subtitle: string|null, tag?: array{label: string, tone: string}, align?: string}|null
     */
    public function introFor(array $filters): ?array
    {
        return null;
    }

    /**
     * A heading displayed below the filters, above the items, according to the chosen filters: a title and, below it,
     * an optional subtitle (the accommodation of the « Demandes » and its type line, decisions
     * 2026-11-21-demandes-titre-sous-filtres and 2026-11-21-demandes-d-une-offre), and an optional `note`, set apart
     * like the note of a form (the end of display of a subscription page, decision 2026-12-04-note-en-tete-liste);
     * `null` by default: none.
     *
     * @param  array<string, mixed>  $filters  validated filters
     * @return array{title: string|null, subtitle: string|null, note?: string|null, title_style?: string}|null
     */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        return null;
    }

    /**
     * The number of records in the list, search and filters included (« 3 demandes »).
     *
     * @param  array<string, mixed>  $filters  validated filters
     */
    final protected function countFor(?string $search, array $filters): int
    {
        return $this->filtered($search, $filters)->count();
    }

    /**
     * The records of the list, search and filters included, to aggregate them (« 3 unread messages »); unordered.
     *
     * @param  array<string, mixed>  $filters  validated filters
     */
    final protected function filteredFor(?string $search, array $filters): Builder|Relation
    {
        return $this->filtered($search, $filters)->reorder();
    }

    /**
     * Is the list offered? When unavailable, it responds like an unknown
     * list (404). Available by default.
     */
    public static function isAvailable(): bool
    {
        return true;
    }

    /**
     * Who may request the list. By default: a logged-in account.
     */
    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user !== null;
    }
}
