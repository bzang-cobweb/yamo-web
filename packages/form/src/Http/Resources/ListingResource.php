<?php

namespace Bza\Form\Http\Resources;

use Bza\Form\Support\AppScreen;
use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A list, as the mobile app displays it (decision
 * 2026-11-18-adresses-liste-generique).
 *
 * @property Listing $resource
 */
class ListingResource extends JsonResource
{
    /**
     * @return array{name: string, title: string, heading: array{title: string|null, subtitle: string|null, note?: string|null}|null, empty: string|null, create: array{label: string, form: string}|null, footer: array{label: string, form: string|null, link: string|null}|null, search: string|null, filters: list<array<string, mixed>>, next_cursor: string|null, items: list<array{id: string, title: string, subtitle: string|null, image: string|null, rating: array{average: float, count: int}|null, highlight: string|null, favorite: array{active: bool, remove: array<string, mixed>, list: string|null, filter: array<string, string>}|null, link: string|null, edit: array{form: string, record: string}|null, actions: list<array{label: string, style: string, confirm: string|null, submission: array<string, mixed>|null, form: array{form: string, record: string}|null}>, tag: array{label: string, tone: string}|null, counter: array{label: string, list: string, filter: array<string, string>}|null, delete: array{label: string, confirm: string, method: string, endpoint: string, destructive: bool, success: array{action: 'profile'|'sign-out'|'back'|'stay'|'reload', message: string}}|null}>}
     */
    public function toArray(Request $request): array
    {
        $cursor = $request->query('cursor');
        $search = $request->query('search');
        $rawFilters = $request->query('filter');
        $filters = $this->resource->validFilters(is_array($rawFilters) ? $rawFilters : []);
        $columns = $this->resource->columnsFor($filters);
        $headerActions = $this->resource->headerActionsFor($filters);
        $sectionTabs = $this->resource->sectionTabsFor($filters);
        $page = $this->resource->page(is_string($cursor) ? $cursor : null, is_string($search) ? $search : null, $filters);
        $items = collect($this->resource->pinnedItems(is_string($cursor) ? $cursor : null, is_string($search) ? $search : null, $filters))
            // Pinned items at the top of the first page (featured offers), then the page.
            ->concat($page->getCollection())
            ->map(fn (Model $record): array => $this->resource->item($record)->toArray())->values()->all();
        $empty = $this->resource->emptyText();
        // An empty list with its empty text: no heading, the text says it once (decision 2026-12-11-liste-vide-sans-doublon).
        $silent = $items === [] && ! is_string($cursor) && $empty !== null && $this->resource->hidesHeadingWhenEmpty();

        // Every form says how it opens: without it, its modal, as before (decision 2026-12-19-sans-indication-une-page).
        return AppScreen::withFormOpenings([
            'name' => $this->resource->key(),
            'title' => $this->resource->titleFor($filters),
            // Under the title, in the top bar (the price per month of a pack, decision 2026-12-14-pack-sous-titre-barre);
            // only when there is one.
            ...(($subtitle = $this->resource->subtitleFor($filters)) === null ? [] : ['subtitle' => $subtitle]),
            // Under « Filters » in its panel: the list's title, for a private list (decision 2026-12-18-filtres-sous-titre-liste).
            ...(($filtersSubtitle = $this->resource->filtersSubtitleFor($filters)) === null || $this->resource->filtersFor($filters) === [] ? [] : ['filters_subtitle' => $filtersSubtitle]),
            /** Heading under the filters, above the items: a title and a subtitle; `null`: none. */
            'heading' => $silent ? null : $this->resource->headingFor($filters, is_string($search) ? $search : null),
            // Above the search, what the list is about (a pack, decision 2026-12-15-page-pack-infos-en-tete); only when
            // there is one.
            ...(($intro = $this->resource->introFor($filters)) === null ? [] : ['intro' => $intro]),
            /** Text displayed when the list is empty; then no heading. */
            'empty' => $empty,
            /** Create button: label and form opened (bound to `record`, with an `icon`, if any); absent for a read-only list. */
            // With how its form opens (contract 2026-12-19-ouverture-servie-partout): as before, bound to a record in a
            // panel, otherwise its modal.
            'create' => ($create = $this->resource->createFor($filters)) === null ? null : [...$create, 'opens_in' => $create['opens_in'] ?? (isset($create['record']) ? AppScreen::SHEET : AppScreen::MODAL)],
            /** A link under the search field that opens an app screen; absent: none (decision 2026-12-05-lien-sous-la-recherche). */
            ...(($topLink = $this->resource->topLinkFor($filters)) === null ? [] : ['top_link' => $topLink]),
            /** Button of the fixed bottom bar: label, form (bound to `record`, if any) or app screen opened; `null`: none. */
            'footer' => $this->resource->footerFor($filters),
            'menu' => $this->resource->actionsMenu(),
            /** The bar fixed at the bottom: tabs between this list and related views; absent: none (decision 2026-12-02-barre-mes-offres). */
            ...($sectionTabs === [] ? [] : ['section_tabs' => $sectionTabs]),
            /** In a panel: `true`, the height of the list; `false`, the maximum height (decision 2026-12-01-panneau-hauteur-servie). */
            'fit_content' => $this->resource->fitsContent(),
            /** The cross of the panel; `false`: none (decision 2026-12-01-sans-croix-servi). */
            'closable' => $this->resource->closable(),
            /** Cards per row; absent: one (decision 2026-11-27-listes-de-favoris). */
            ...($columns > 1 ? ['columns' => $columns] : []),
            /** The « ⋮ » menu of the top bar: actions shaped like a card's buttons; absent: none. */
            /** An icon of the top bar, left of the « ⋮ » menu; absent: none. */
            ...(($barAction = $this->resource->barActionFor($filters)) === null ? [] : ['bar_action' => $barAction]),
            ...($headerActions === [] ? [] : ['header_actions' => array_map(fn (array $action): array => [
                'label' => $action['label'],
                'style' => $action['style'],
                'confirm' => $action['confirm'],
                'submission' => $action['submission']?->toArray(),
                'form' => $action['form'],
                'link' => $action['link'] ?? null,
                // A served list opened in a panel, with its filters (decision 2026-12-04-tarifs-en-panneau); absent: none.
                ...(isset($action['list']) ? ['list' => $action['list'], 'filter' => (object) ($action['filter'] ?? [])] : []),
                // How it opens; without it, as before: a list or a form in a panel over this list (decision
                // 2026-12-19-sans-indication-une-page).
                ...(($opensIn = $action['opens_in'] ?? (isset($action['list']) || $action['form'] !== null ? AppScreen::SHEET : null)) === null ? [] : ['opens_in' => $opensIn]),
            ], $headerActions)]),
            /** Help text of the search field; `null`: list not searchable, `?search=` ignored. */
            'search' => $this->resource->searchPlaceholder(),
            /** Filters offered, as form fields (`?filter[name]=value`); empty: list without filters. */
            'filters' => array_map(fn (Field $field): array => $field->asFilter()->toArray(), $this->resource->filtersFor($filters)),
            /** Cursor of the next page, to send back as `?cursor=`; `null`: nothing more after. */
            'next_cursor' => $page->nextCursor()?->encode(),
            /** Page items: `image` is the photo displayed above the title; `edit` opens the form bound to the record (`?record=`), `delete` describes the removal. */
            'items' => $items,
            /** Where the app reports the cards that appeared on screen, which count a view; absent: nothing reported (decision 2026-12-20-vues-reelles). */
            ...(($seen = $this->resource->seen()) === null ? [] : ['seen' => $seen]),
        ]);
    }
}
