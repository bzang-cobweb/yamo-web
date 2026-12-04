<?php

namespace Modules\Subscription\Filament\Resources\SubscriptionResource\Pages;

use App\Filament\Pages\Concerns\HasNoBreadcrumbs;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Subscription\Filament\Resources\SubscriptionResource;

class ListSubscriptions extends ListRecords
{
    use HasNoBreadcrumbs;

    protected static string $resource = SubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
