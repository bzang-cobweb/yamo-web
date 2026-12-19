<?php

namespace Bza\Form\Support;

/**
 * The app screens a served link opens (decision 2026-12-19-routes-forms-et-pages): a form, `/forms/{name}` with its
 * record (`/forms/offer.offer`, `/forms/subscription.confirmation?record=12`), or a served page, `/pages/{name}`
 * (`/pages/offer.23`). Neither belongs to the profile: the app opens them anywhere, a form on a page unless the server
 * says `opens_in: sheet`.
 */
final class AppScreen
{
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
}
