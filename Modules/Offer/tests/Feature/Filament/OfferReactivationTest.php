<?php

namespace Modules\Offer\Tests\Feature\Filament;

use Livewire\Livewire;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Services\MemberMeasureService;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Filament\Resources\OfferResource\Pages\EditOffer;
use Modules\Offer\Models\Offer;

/**
 * « Réactiver » une annonce désactivée par l'équipe, au back-office (contrat 2026-12-21-mesures-d-un-signalement) : son
 * statut ne se change pas dans le formulaire ; « Réactiver » la republie et le dit dans le fil de la mesure.
 */
class OfferReactivationTest extends AuthFilamentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CH', 'currency' => 'CHF']);
    }

    public function test_the_team_reactivates_a_deactivated_offer(): void
    {
        $offer = Offer::factory()->at(Address::factory()->create())->create([
            'status' => 'published', 'title' => ['fr' => 'Studio'], 'price' => '1000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'long_term', 'bedrooms' => 0],
        ]);
        $report = MemberReport::query()->create(['reporter_id' => User::factory()->create()->getKey(), 'reported_id' => $offer->user_id, 'offer_id' => $offer->getKey(), 'reason' => MemberReportReasonEnum::FRAUD, 'message' => 'Arnaque.']);
        $this->actingAsSuperAdmin();
        $measure = app(MemberMeasureService::class)->deactivateReportedOffer($report, null);

        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->assertFormFieldIsDisabled('status')
            ->assertActionVisible('reactivate')
            ->callAction('reactivate');

        $this->assertSame(OfferStatusEnum::PUBLISHED, $offer->fresh()->status);
        $this->assertNotNull($measure->fresh()->ended_at);
        $this->assertSame('Annonce réactivée', $measure->conversationStepLabel($measure->conversationFor()->messages()->reorder()->latest('created_at')->first()));
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])->assertActionHidden('reactivate');
        $this->assertSame(1, MemberMeasure::query()->count());
    }

    public function test_the_team_deactivates_an_offer_without_a_report(): void
    {
        // Contrat 2026-12-21-mesures-sans-signalement.
        $offer = Offer::factory()->at(Address::factory()->create())->create([
            'status' => 'published', 'title' => ['fr' => 'Studio'], 'price' => '1000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'long_term', 'bedrooms' => 0],
        ]);
        $offer->user->forceFill(['locale' => 'fr'])->save();
        $this->actingAsSuperAdmin();

        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->assertActionHidden('measureMessages')
            ->callAction('deactivate', data: ['rule' => 'false_info'])
            ->assertHasNoActionErrors();

        $this->assertSame(OfferStatusEnum::DEACTIVATED, $offer->fresh()->status);
        $measure = MemberMeasure::query()->sole();
        $this->assertSame([MemberMeasure::OFFER_DEACTIVATED, (int) $offer->getKey(), null], [$measure->kind, (int) $measure->offer_id, $measure->report_id]);
        $this->assertStringStartsWith("L'équipe Stay a constaté que votre annonce « Studio » ne respecte pas nos règles : « Informations fausses ».", $measure->conversationFor()->messages()->first()->body);
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->assertActionHidden('deactivate')
            ->assertActionVisible('measureMessages')
            ->assertActionVisible('reactivate');
    }
}
