<?php

namespace Modules\Auth\Filament\Resources\MemberReportResource\Pages;

use App\Filament\Pages\Concerns\HasNoBreadcrumbs;
use Filament\Resources\Pages\ListRecords;
use Modules\Auth\Filament\Resources\MemberReportResource;

class ListMemberReports extends ListRecords
{
    use HasNoBreadcrumbs;

    protected static string $resource = MemberReportResource::class;
}
