<?php

namespace Modules\Offer\Tests\Feature\Filament;

use Filament\Actions\RestoreAction;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ViewMemberReport;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberNotice;
use Modules\Auth\Services\MemberMeasureService;
use Modules\Auth\Services\SuspensionService;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Conversation\Events\ConversationSerializing;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Filament\Resources\OfferResource\Pages\EditOffer;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\OfferModerationService;
use Modules\Offer\Support\OfferSpaceMenu;

/**
 * « Réactiver » une annonce désactivée par l'équipe, au back-office (contrat 2026-12-21-mesures-d-un-signalement) : son
 * statut ne se change pas dans le formulaire ; « Réactiver » lui rend son statut d'avant et le dit dans le fil de la mesure.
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

    /** Décision 2026-12-25-reactivee-son-statut-d-avant : jamais mise en ligne sans l'accord de son annonceur. */
    public function test_a_reactivated_offer_gets_its_former_status_back(): void
    {
        $cases = [
            'published' => ['Elle sera de nouveau publiée', 'Votre annonce « Studio » est de nouveau en ligne.'],
            'draft' => ['Elle reviendra en brouillon', 'Votre annonce « Studio » a été réactivée. Elle est en brouillon : vérifiez-la, puis publiez-la.'],
            'archived' => ['Elle redeviendra archivée', 'Votre annonce « Studio » a été réactivée. Elle est archivée, comme avant.'],
        ];
        foreach ($cases as $status => [$window, $text]) {
            [$offer] = $this->reportedOffer();
            $offer->forceFill(['status' => $status])->save();
            Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
                ->callAction('deactivate', data: ['rule' => 'false_info'])->assertHasNoActionErrors()
                ->mountAction('reactivate')->assertMountedActionModalSee($window)->callMountedAction()
                ->assertFormSet(['status' => $status]);

            $this->assertSame([$status, null], [$offer->fresh()->status->value, $offer->fresh()->status_before_deactivation], $status);
            $measure = MemberMeasure::query()->where('offer_id', $offer->getKey())->sole();
            $this->assertSame($text, $measure->conversationFor()->messages()->reorder()->latest('id')->first()->body);
            Notification::assertSentTo($offer->user, MemberNotice::class, fn (MemberNotice $notice): bool => $notice->subject === 'Annonce réactivée');
        }
    }

    public function test_an_unknown_former_status_gives_a_draft_and_deactivating_twice_keeps_the_first_one(): void
    {
        [$offer] = $this->reportedOffer();
        $service = app(OfferModerationService::class);

        $service->deactivate($offer, null);
        $service->deactivate($offer, null);
        $service->reactivate($offer);
        $this->assertSame(OfferStatusEnum::PUBLISHED, $offer->fresh()->status);

        // Désactivée avant que le statut soit retenu.
        $offer->forceFill(['status' => 'deactivated'])->save();
        $service->reactivate($offer);
        $this->assertSame(OfferStatusEnum::DRAFT, $offer->fresh()->status);
    }

    public function test_the_drafts_of_a_closed_account_are_not_published_by_a_reactivation(): void
    {
        [$offer] = $this->reportedOffer();
        $draft = Offer::factory()->create(['user_id' => $offer->user_id, 'status' => 'draft']);
        $service = app(OfferModerationService::class);

        $service->closeAccount($offer->user, null);
        $this->assertSame(['deactivated', 'deactivated'], [$offer->fresh()->status->value, $draft->fresh()->status->value]);
        $service->reactivate($offer->fresh());
        $service->reactivate($draft->fresh());
        $this->assertSame(['published', 'draft'], [$offer->fresh()->status->value, $draft->fresh()->status->value]);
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

    public function test_a_deleted_offer_is_restored_before_being_reactivated(): void
    {
        [$offer, $report] = $this->reportedOffer();
        $this->actingAsSuperAdmin();
        $measure = app(MemberMeasureService::class)->deactivateReportedOffer($report, null);
        $offer->refresh()->delete();

        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->assertActionHidden('reactivate')
            // Demandé quand même, depuis une page restée ouverte : rien ne change.
            ->call('mountAction', 'reactivate')
            ->call('callMountedAction');
        $this->assertSame(OfferStatusEnum::DEACTIVATED, Offer::withTrashed()->find($offer->getKey())->status);
        $this->assertNull($measure->fresh()->ended_at);

        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->callAction(RestoreAction::class)
            ->assertActionVisible('reactivate');

        $this->assertSame(OfferStatusEnum::DEACTIVATED, $offer->fresh()->status);
        $this->assertNull($measure->fresh()->ended_at);
    }

    /** @return array{0: Offer, 1: MemberReport} une annonce signalée, au back-office */
    private function reportedOffer(): array
    {
        $offer = Offer::factory()->at(Address::factory()->create())->create([
            'status' => 'published', 'title' => ['fr' => 'Studio'], 'price' => '1000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'long_term', 'bedrooms' => 0],
        ]);
        $offer->user->forceFill(['locale' => 'fr'])->save();
        $report = MemberReport::query()->create(['reporter_id' => User::factory()->create()->getKey(), 'reported_id' => $offer->user_id, 'offer_id' => $offer->getKey(), 'reason' => MemberReportReasonEnum::FALSE_INFO, 'message' => 'Fausses photos.']);
        Notification::fake();
        $this->actingAsSuperAdmin();

        return [$offer, $report];
    }

    public function test_a_warning_from_an_offer_report_names_the_offer_and_keeps_it_online(): void
    {
        // Décision 2026-12-22-mesures-pour-une-annonce.
        [$offer, $report] = $this->reportedOffer();

        // Fermer le compte n'est pas proposé pour une annonce.
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->callAction('handle', data: ['action' => 'deleted', 'confirm_deletion' => true])
            ->assertHasActionErrors(['action']);
        $this->assertNull($report->fresh()->handled_at);

        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->callAction('handle', data: ['action' => 'warning'])->assertHasNoActionErrors();
        $this->assertSame(OfferStatusEnum::PUBLISHED, $offer->fresh()->status);
        $measure = MemberMeasure::query()->sole();
        $this->assertSame([MemberMeasure::WARNING, (int) $offer->getKey()], [$measure->kind, (int) $measure->offer_id]);
        $this->assertStringStartsWith("Votre annonce « Studio » a été signalée à l'équipe Stay", $measure->conversationFor()->messages()->first()->body);
        Notification::assertSentTo($offer->user, MemberNotice::class, fn (MemberNotice $notice): bool => $notice->subject === 'Avertissement sur votre annonce « Studio »');

        // Son fil : le motif au titre, l'annonce dessous, « Voir l'annonce » ; dans les « Messages » de l'annonce.
        app()->setLocale('fr');
        $event = new ConversationSerializing($measure->conversationFor(), $offer->user, []);
        event($event);
        $this->assertSame(['Avertissement · Informations fausses', 'Studio', OfferSpaceMenu::link($offer)], [$measure->pageTitle(), $event->data['type_label'], $event->data['menu'][0]['link']]);
        $this->assertSame("Avertissement · Stay\nStudio · Informations fausses", $measure->conversationCard(MemberMeasure::TOPIC, $offer->user)['context']);
        // L'équipe lui répond aussi depuis la fiche de l'annonce.
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])->assertActionVisible('measureMessages')->assertActionVisible('deactivate');

        // L'annonce supprimée entre-temps : l'avertissement reste général.
        $offer->delete();
        $this->assertNull(app(MemberMeasureService::class)->warn($offer->user, $report->reason, null, $report->fresh())->offer_id);
    }

    public function test_a_suspension_from_an_offer_report_also_deactivates_the_offer_for_good(): void
    {
        [$offer, $report] = $this->reportedOffer();
        $other = Offer::factory()->create(['user_id' => $offer->user_id, 'status' => 'published']);

        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->callAction('handle', data: ['action' => 'suspended'])->assertHasNoActionErrors()
            // La réponse de l'équipe va au fil de l'annonce, le seul où il peut écrire.
            ->assertActionVisible('measureMessages');
        $this->assertTrue($offer->user->fresh()->isSuspended());
        $this->assertSame([OfferStatusEnum::DEACTIVATED, OfferStatusEnum::PUBLISHED], [$offer->fresh()->status, $other->fresh()->status]);
        $this->assertSame([MemberMeasure::OFFER_DEACTIVATED, MemberMeasure::SUSPENDED], MemberMeasure::query()->oldest('id')->pluck('kind')->all());
        $this->assertSame(MemberMeasure::OFFER_DEACTIVATED, app(MemberMeasureService::class)->forReport($report)?->kind);
        // Une seule alerte, celle de la suspension.
        Notification::assertSentToTimes($offer->user, MemberNotice::class, 1);

        // Le compte réactivé, l'annonce reste désactivée.
        app(SuspensionService::class)->reactivate($offer->user->fresh());
        $this->assertSame(OfferStatusEnum::DEACTIVATED, $offer->fresh()->status);
    }
}
