<?php

namespace Modules\Auth\Tests\Feature\Filament;

use Livewire\Livewire;
use Modules\Auth\Enums\MemberReportActionEnum;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ListMemberReports;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ViewMemberReport;
use Modules\Auth\Filament\Resources\UserResource;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Offer\Filament\Resources\OfferResource;
use Modules\Offer\Models\Offer;

/**
 * Les signalements de membres dans le back-office (décision 2026-12-20-signaler-un-membre) : ceux à traiter par défaut,
 * leur nombre dans le menu, « Marquer traité ».
 */
class MemberReportResourceTest extends AuthFilamentTestCase
{
    private function report(): MemberReport
    {
        return MemberReport::query()->create([
            'reporter_id' => User::factory()->create()->getKey(),
            'reported_id' => User::factory()->create()->getKey(),
            'reason' => MemberReportReasonEnum::FRAUD,
            'message' => 'Il demande un paiement hors de l\'app.',
        ]);
    }

    public function test_the_list_needs_the_users_view_permission(): void
    {
        $this->actingAsUserWith();

        Livewire::test(ListMemberReports::class)->assertForbidden();
    }

    public function test_pending_reports_are_listed_counted_and_handled(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_USERS, PermissionEnum::UPDATE_USERS);
        $report = $this->report();
        $handled = $this->report();
        $handled->forceFill(['handled_at' => now()])->save();

        $this->assertSame('1', MemberReportResource::getNavigationBadge());
        // La liste : sans le message, sans « Marquer traité » ; la ligne ouvre son détail.
        Livewire::test(ListMemberReports::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$report])
            ->assertCanNotSeeTableRecords([$handled])
            ->assertTableColumnDoesNotExist('message')
            ->assertTableActionDoesNotExist('handle');
        // Le détail : les deux membres vers leur fiche, le message, « Marquer traité ».
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->assertOk()
            ->assertSee(UserResource::getUrl('edit', ['record' => $report->reported_id]))
            ->assertSee(UserResource::getUrl('edit', ['record' => $report->reporter_id]))
            ->assertSee("Il demande un paiement hors de l'app.")
            // « Marquer traité » : la mesure prise est obligatoire, la note facultative (contrat
            // 2026-12-20-suspension-et-suite-des-signalements).
            ->callAction('handle', data: ['action' => null])
            ->assertHasFormErrors(['action' => 'required']);
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->callAction('handle', data: ['action' => 'warning', 'note' => 'Averti par message.']);

        $this->assertSame([MemberReportActionEnum::WARNING, 'Averti par message.'], [$report->fresh()->action, $report->fresh()->note]);
        $this->assertNotNull($report->fresh()->handled_at);
        // Un avertissement ne suspend pas.
        $this->assertFalse($report->reported->fresh()->isSuspended());
        $this->assertNull(MemberReportResource::getNavigationBadge());
    }

    public function test_the_super_admin_sees_and_does_everything(): void
    {
        // « le super admin n'est pas un droit […] doit tout voir et faire ».
        $admin = $this->actingAsSuperAdmin();
        $report = $this->report();

        Livewire::test(ListMemberReports::class)->assertOk()->assertCanSeeTableRecords([$report]);
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])->callAction('handle', data: ['action' => 'none']);
        $this->assertNotNull($report->fresh()->handled_at);
        $this->assertTrue($admin->can('delete', $report));
    }

    public function test_a_report_is_deleted_from_its_page_with_the_delete_permission(): void
    {
        // « ajouter la suppression ».
        $this->actingAsUserWith(PermissionEnum::VIEW_USERS);
        $report = $this->report();
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])->assertActionHidden('delete');

        $this->actingAsUserWith(PermissionEnum::VIEW_USERS, PermissionEnum::DELETE_USERS);
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])->callAction('delete');
        $this->assertModelMissing($report);
    }

    public function test_handling_with_suspended_suspends_the_member_and_others_are_one_click_away(): void
    {
        // Contrat 2026-12-20-suspension-et-suite-des-signalements.
        $this->actingAsUserWith(PermissionEnum::VIEW_USERS, PermissionEnum::UPDATE_USERS);
        $report = $this->report();
        $other = MemberReport::query()->create(['reporter_id' => User::factory()->create()->getKey(), 'reported_id' => $report->reported_id, 'reason' => MemberReportReasonEnum::BEHAVIOR, 'message' => 'Insultes.']);
        $this->assertSame(1, $report->othersAboutSameMember());

        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->assertSee('1 autre signalement')
            ->callAction('handle', data: ['action' => 'suspended', 'note' => '']);

        $report = $report->fresh();
        $this->assertSame([MemberReportActionEnum::SUSPENDED, null], [$report->action, $report->note]);
        $member = $report->reported;
        $this->assertTrue($member->isSuspended());
        // Sans note : le motif du signalement en motif de la suspension.
        $this->assertSame('Signalement : Fraude ou arnaque', $member->suspension_reason);
        // La liste filtrée sur ce membre : ses deux signalements, la mesure en colonne.
        Livewire::test(ListMemberReports::class)
            ->filterTable('handled', null)
            ->filterTable('reported_id', (string) $member->getKey())
            ->assertCanSeeTableRecords([$report, $other])
            ->assertTableColumnStateSet('action', 'Compte suspendu', $report);
    }

    public function test_the_list_filters_by_who_reported(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_USERS);
        $report = $this->report();
        $sameReporter = MemberReport::query()->create(['reporter_id' => $report->reporter_id, 'reported_id' => User::factory()->create()->getKey(), 'reason' => MemberReportReasonEnum::BEHAVIOR, 'message' => 'Insultes.']);
        $other = $this->report();

        Livewire::test(ListMemberReports::class)
            ->assertTableFilterExists('reporter_id')
            ->filterTable('reporter_id', (string) $report->reporter_id)
            ->assertCanSeeTableRecords([$report, $sameReporter])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_the_list_filters_by_reason(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_USERS);
        $fraud = $this->report();
        $behavior = MemberReport::query()->create(['reporter_id' => User::factory()->create()->getKey(), 'reported_id' => User::factory()->create()->getKey(), 'reason' => MemberReportReasonEnum::BEHAVIOR, 'message' => 'Insultes.']);

        Livewire::test(ListMemberReports::class)
            ->filterTable('reason', MemberReportReasonEnum::FRAUD->value)
            ->assertCanSeeTableRecords([$fraud])
            ->assertCanNotSeeTableRecords([$behavior]);
    }

    public function test_an_offer_report_shows_its_offer_in_the_list_the_filter_and_the_detail(): void
    {
        // Contrat 2026-12-21-signaler-une-annonce : colonne, filtre et détail « Annonce », vers sa page.
        $this->actingAsSuperAdmin();
        $memberReport = $this->report();
        $offer = Offer::factory()->create(['user_id' => $memberReport->reported_id, 'title' => ['fr' => 'Studio à Bonapriso']]);
        $offerReport = MemberReport::query()->create(['reporter_id' => User::factory()->create()->getKey(), 'reported_id' => $offer->user_id, 'offer_id' => $offer->getKey(), 'reason' => MemberReportReasonEnum::FALSE_INFO, 'message' => 'Fausses photos.']);

        Livewire::test(ListMemberReports::class)
            ->assertTableColumnStateSet('offer_title', 'Studio à Bonapriso', $offerReport)
            ->assertTableColumnStateSet('offer_title', null, $memberReport)
            ->filterTable('offer_id', (string) $offer->getKey())
            ->assertCanSeeTableRecords([$offerReport])
            ->assertCanNotSeeTableRecords([$memberReport]);

        Livewire::test(ViewMemberReport::class, ['record' => $offerReport->getKey()])
            ->assertSee('Studio à Bonapriso')
            ->assertSee('Informations fausses')
            ->assertSee(OfferResource::getUrl('edit', ['record' => $offer]), escape: false);
        $this->assertSame(OfferResource::getUrl('edit', ['record' => $offer]), $offerReport->offerAdminUrl());
        $this->assertNull($memberReport->offerAdminUrl());
    }
}
