<?php

namespace Modules\Subscription\Filament\Resources\SubscriptionPackResource\Pages;

use App\Filament\Pages\Concerns\HasRecordTitleBreadcrumbs;
use Filament\Resources\Pages\ViewRecord;
use Modules\Subscription\Filament\AddPackDaysAction;
use Modules\Subscription\Filament\RemindPackAction;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\Tables\SubscriptionPackTable;

/** La fiche d'un pack ; en tête, ses messages avec l'équipe, « Rappeler » et « Ajouter des jours ». */
class ViewSubscriptionPack extends ViewRecord
{
    use HasRecordTitleBreadcrumbs;

    protected static string $resource = SubscriptionPackResource::class;

    protected function getHeaderActions(): array
    {
        return [SubscriptionPackTable::messagesAction(), RemindPackAction::make(), AddPackDaysAction::make()];
    }
}
