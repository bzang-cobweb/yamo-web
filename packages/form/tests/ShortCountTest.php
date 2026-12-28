<?php

namespace Bza\Form\Tests;

use Bza\Form\Support\ListItem;
use Bza\Form\Support\ShortCount;

/** Large counters shortened by the server (decision 2026-12-29-nombres-en-k). */
class ShortCountTest extends TestCase
{
    public function test_a_large_number_is_shortened_and_never_rounded_up(): void
    {
        $expected = [0 => '0', 999 => '999', 1000 => '1 K', 1240 => '1,2 K', 1999 => '1,9 K', 12_400 => '12,4 K', 99_999 => '99,9 K', 124_900 => '124 K', 999_999 => '999 K', 1_000_000 => '1 M', 3_450_000 => '3,4 M'];
        foreach ($expected as $count => $text) {
            $this->assertSame(str_replace(' ', "\u{a0}", $text), ShortCount::format($count, 'fr'));
        }
        $this->assertSame('1.2K', ShortCount::format(1240, 'en'));
        $this->assertSame("1,2\u{a0}K", ShortCount::format(1240, 'de'));
    }

    public function test_an_item_serves_the_shortened_text_next_to_the_exact_number(): void
    {
        app()->setLocale('fr');
        $item = ListItem::make(1, 'Studio')->rating(4.8, 1240, showCount: true)->views(15_300, '15300 vues')->clicks(12, '12 clics')->toArray();

        $this->assertSame(1240, $item['rating']['count']);
        $this->assertSame("1,2\u{a0}K", $item['rating']['count_text']);
        $this->assertSame("15,3\u{a0}K", $item['views']['count_text']);
        // Screen readers keep the exact number.
        $this->assertSame('15300 vues', $item['views']['label']);
        $this->assertArrayNotHasKey('count_text', $item['clicks']);
    }
}
