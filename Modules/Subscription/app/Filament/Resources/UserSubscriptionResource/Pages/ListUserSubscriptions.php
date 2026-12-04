<?php

namespace Modules\Subscription\Filament\Resources\UserSubscriptionResource\Pages;

use App\Filament\Pages\Concerns\HasNoBreadcrumbs;
use Filament\Resources\Pages\ListRecords;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource;

class ListUserSubscriptions extends ListRecords
{
    use HasNoBreadcrumbs;

    protected static string $resource = UserSubscriptionResource::class;
}
