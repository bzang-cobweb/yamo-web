<?php

namespace Modules\Subscription\Filament\Resources\SubscriptionResource\Pages;

use App\Filament\Pages\Concerns\HasNoBreadcrumbs;
use Filament\Resources\Pages\CreateRecord;
use Modules\Subscription\Filament\Resources\SubscriptionResource;

class CreateSubscription extends CreateRecord
{
    use HasNoBreadcrumbs;

    protected static string $resource = SubscriptionResource::class;
}
