<?php

namespace Modules\Offer\Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Une réservation ne s'annule qu'à un endroit, `BookingService::markCancelled()` (décision
 * 2026-12-25-un-seul-evenement-d-annulation). Cherché : l'écriture de `cancelled_at`, et l'envoi de `BookingCancelled`. Pas vu : une
 * requête SQL brute, ou un statut posé seul, sans sa date.
 */
class BookingCancellationSinglePlaceTest extends TestCase
{
    public function test_a_booking_is_cancelled_in_one_place(): void
    {
        $found = ['date' => [], 'event' => []];
        foreach ([base_path('Modules'), app_path()] as $root) {
            foreach (File::allFiles($root) as $file) {
                if ($file->getExtension() !== 'php' || ! preg_match('#(^|/)app/#', $file->getRelativePathname()) && $root !== app_path()) {
                    continue;
                }
                $code = $file->getContents();
                $found['date'] = [...$found['date'], ...array_fill(0, preg_match_all("/'cancelled_at'\s*=>\s*+(?!'datetime')|->cancelled_at\s*=[^=]/", $code), $file->getFilename())];
                $found['event'] = [...$found['event'], ...array_fill(0, preg_match_all('/BookingCancelled::dispatch|new BookingCancelled\(/', $code), $file->getFilename())];
            }
        }

        $this->assertSame(['date' => ['BookingService.php'], 'event' => ['BookingService.php']], $found);
    }
}
