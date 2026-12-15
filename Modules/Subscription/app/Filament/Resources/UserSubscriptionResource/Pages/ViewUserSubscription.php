<?php

namespace Modules\Subscription\Filament\Resources\UserSubscriptionResource\Pages;

use App\Filament\Pages\Concerns\HasRecordTitleBreadcrumbs;
use Filament\Resources\Pages\ViewRecord;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\Tables\UserSubscriptionTable;

/** La fiche d'un abonnement de membre ; en tête, ses messages, valider, refuser, comme sur sa ligne. */
class ViewUserSubscription extends ViewRecord
{
    use HasRecordTitleBreadcrumbs;

    protected static string $resource = UserSubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return UserSubscriptionTable::actions();
    }
}
