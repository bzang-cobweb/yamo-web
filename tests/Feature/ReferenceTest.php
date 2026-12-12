<?php

namespace Tests\Feature;

use App\Support\Reference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Offer\Models\Offer;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Models\UserSubscription;
use Tests\TestCase;

/**
 * Les références lisibles (décision 2026-12-12-references) : « STAY-CMBK-… » une réservation, « STAY-CMOFSB-… » et
 * « STAY-CMPASB-… » l'abonnement d'une offre et d'un partenaire ; six caractères sans ambiguïté, jamais deux fois la même.
 */
class ReferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_three_shapes_and_their_characters(): void
    {
        $this->assertMatchesRegularExpression('/^STAY-CMBK-[A-HJ-NP-Z2-9]{6}$/', Reference::make('cm', Reference::BOOKING, fn (): bool => false));
        $this->assertStringStartsWith('STAY-CMOFSB-', UserSubscription::newReference('CM', Offer::class));
        $this->assertStringStartsWith('STAY-CMPASB-', UserSubscription::newReference('CM', Partner::class));
        $this->assertDoesNotMatchRegularExpression('/[01IOL]/', substr(Reference::make('CM', Reference::BOOKING, fn (): bool => false), -6));
    }

    public function test_a_taken_reference_is_drawn_again(): void
    {
        $seen = [];
        $reference = Reference::make('CM', Reference::BOOKING, function (string $candidate) use (&$seen): bool {
            $seen[] = $candidate;

            return count($seen) < 3;
        });

        $this->assertCount(3, $seen);
        $this->assertSame($seen[2], $reference);
    }
}
