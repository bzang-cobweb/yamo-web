<?php

namespace Modules\Subscription\Filament\Resources\SubscriptionPackResource\Pages;

use App\Filament\Pages\Concerns\HasNoBreadcrumbs;
use Filament\Resources\Pages\ListRecords;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource;

class ListSubscriptionPacks extends ListRecords
{
    use HasNoBreadcrumbs;

    protected static string $resource = SubscriptionPackResource::class;
}
