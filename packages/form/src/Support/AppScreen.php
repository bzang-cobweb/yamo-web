<?php

namespace Bza\Form\Support;

/**
 * The app screens a served link opens (decision 2026-12-19-routes-forms-et-pages), and how it opens them (contract
 * 2026-12-19-ouverture-servie-partout): five kinds of targets — a form (`/forms/{name}?record=`), a served list
 * (`/lists/{name}`), a served page (`/pages/{name}`), a member's profile (`/members/{id}`), an app screen (`/offers/12`) —
 * each opening as a `page`, a `sheet` or (a form) a `modal`. An app screen always opens as a page.
 */
final class AppScreen
{
    /** A real page, with its back arrow. */
    public const PAGE = 'page';

    /** A panel, the height of its content. */
    public const SHEET = 'sheet';

    /** The full-height sheet of a form, with its own stack. */
    public const MODAL = 'modal';

    /** @var list<string> */
    public const OPENINGS = [self::PAGE, self::SHEET, self::MODAL];

    /** The screen of the form `$form`, bound to `$record` if any. */
    public static function form(string $form, string|int|null $record = null): string
    {
        return '/forms/'.$form.($record === null || $record === '' ? '' : '?record='.$record);
    }

    /** The served page `$page` (a module's menu: `offer.23`, `partner.4.subscription`, `pack.60`). */
    public static function page(string $page): string
    {
        return '/pages/'.$page;
    }

    /** The served list `$list` (its filters are served beside it, `filter`). */
    public static function list(string $list): string
    {
        return '/lists/'.$list;
    }

    /** A member's profile. */
    public static function member(string|int $id): string
    {
        return '/members/'.$id;
    }

    /**
     * The kind of target `$link` opens, read like the app reads it: `form`, `list`, `page`, `member` or `screen`.
     */
    public static function kind(string $link): string
    {
        return match (true) {
            preg_match('#^/(?:forms|profile)/(?:page/)?(?!menu$|lists$|code$|page$)[^/?\#]+(?:\?.*)?$#', $link) === 1 => 'form',
            preg_match('#^/(?:profile/)?lists/[^/?\#]+$#', $link) === 1 => 'list',
            preg_match('#^/(?:pages|profile/menu)/[^/?\#]+$#', $link) === 1 => 'page',
            preg_match('#^/members/\d+$#', $link) === 1 => 'member',
            default => 'screen',
        };
    }

    /**
     * Every served form that does not say how it opens gets its modal, as before (decision
     * 2026-12-19-sans-indication-une-page: without `opens_in`, the app opens a page): a node with a `form` (a name, or
     * `{form, record}`) or a form `link`, and no `opens_in`; the old `page: true` of a menu line stays a page. Walks the whole payload.
     *
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    public static function withFormOpenings(array $payload): array
    {
        $named = fn (mixed $form): bool => (is_string($form) && $form !== '') || (is_array($form) && is_string($form['form'] ?? null) && $form['form'] !== '');
        $nested = array_key_exists('form', $payload) && is_array($payload['form']);
        if (($payload['opens_in'] ?? null) === null) {
            if (array_key_exists('form', $payload) && $named($payload['form'])) {
                $payload['opens_in'] = ($payload['page'] ?? false) === true ? self::PAGE : self::MODAL;
            } elseif (is_string($payload['link'] ?? null) && self::kind($payload['link']) === 'form' && ! str_starts_with($payload['link'], '/forms/page/')) {
                // A form served as a link (`/forms/x?record=1`): its modal too.
                $payload['opens_in'] = self::MODAL;
            }
        }
        foreach ($payload as $key => $value) {
            // A `{form, record}` target is the node's own: not a link of its own.
            if (is_array($value) && ! ($nested && $key === 'form')) {
                $payload[$key] = self::withFormOpenings($value);
            }
        }

        return $payload;
    }

    /**
     * How `$link` opens: an app screen always as a page; otherwise `$opensIn`.
     */
    public static function opensIn(string $link, string $opensIn): string
    {
        return self::kind($link) === 'screen' ? self::PAGE : $opensIn;
    }
}
