<?php

namespace Modules\Auth\Tests\Feature\Filament;

use Livewire\Livewire;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ListMemberReports;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ViewMemberReport;
use Modules\Auth\Filament\Resources\UserResource;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;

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
            ->callAction('handle');

        $this->assertNotNull($report->fresh()->handled_at);
        $this->assertNull(MemberReportResource::getNavigationBadge());
    }

    public function test_the_super_admin_sees_and_does_everything(): void
    {
        // « le super admin n'est pas un droit […] doit tout voir et faire ».
        $admin = $this->actingAsSuperAdmin();
        $report = $this->report();

        Livewire::test(ListMemberReports::class)->assertOk()->assertCanSeeTableRecords([$report]);
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])->callAction('handle');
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
}
