<?php

namespace Modules\Auth\Tests\Feature\Filament;

use Livewire\Livewire;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ListMemberReports;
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
        Livewire::test(ListMemberReports::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$report])
            ->assertCanNotSeeTableRecords([$handled])
            ->callTableAction('handle', $report);

        $this->assertNotNull($report->fresh()->handled_at);
        $this->assertNull(MemberReportResource::getNavigationBadge());
    }
}
