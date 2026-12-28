<?php

namespace Bza\Form\Support;

use Illuminate\Support\Number;

/**
 * A counter as the app shows it (reviews, views, clicks…): whole up to 999, then « 1,2 K », « 15 K », « 3,4 M »
 * (decision 2026-12-29-nombres-en-k). Rounded down, never up: 1 999 is « 1,9 K », not « 2 K ».
 */
final class ShortCount
{
    public static function format(int $count, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if ($count < 1000) {
            return (string) $count;
        }

        [$divisor, $unit] = $count < 1_000_000 ? [1000, 'K'] : [1_000_000, 'M'];
        // One decimal below 100 (« 12,4 K »), none above (« 124 K »).
        $value = $count < 100 * $divisor ? intdiv($count * 10, $divisor) / 10 : intdiv($count, $divisor);

        // A non-breaking space, except in English (« 1.2K »).
        return Number::format($value, maxPrecision: 1, locale: $locale).($locale === 'en' ? '' : "\u{a0}").$unit;
    }

    /**
     * What an item serves next to its `count`: the shortened text, only when it differs from the number.
     *
     * @return array{count_text?: string}
     */
    public static function served(int $count): array
    {
        return $count < 1000 ? [] : ['count_text' => self::format($count)];
    }
}
