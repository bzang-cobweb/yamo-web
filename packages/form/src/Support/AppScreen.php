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
     * How `$link` opens: an app screen always as a page; otherwise `$opensIn`.
     */
    public static function opensIn(string $link, string $opensIn): string
    {
        return self::kind($link) === 'screen' ? self::PAGE : $opensIn;
    }
}
