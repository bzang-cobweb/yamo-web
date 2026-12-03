<?php

namespace Modules\Subscription\Filament\Resources\SubscriptionResource\Pages;

use App\Filament\Pages\Concerns\HasNoBreadcrumbs;
use Filament\Resources\Pages\ListRecords;
use Modules\Subscription\Filament\Resources\SubscriptionResource;

class ListSubscriptions extends ListRecords
{
    use HasNoBreadcrumbs;

    protected static string $resource = SubscriptionResource::class;
}
