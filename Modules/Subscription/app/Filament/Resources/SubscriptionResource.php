<?php

namespace Modules\Subscription\Filament\Resources;

use App\Filament\AbstractResource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Subscription\Filament\Resources\SubscriptionResource\Pages\CreateSubscription;
use Modules\Subscription\Filament\Resources\SubscriptionResource\Pages\EditSubscription;
use Modules\Subscription\Filament\Resources\SubscriptionResource\Pages\ListSubscriptions;
use Modules\Subscription\Filament\Resources\SubscriptionResource\Schemas\SubscriptionForm;
use Modules\Subscription\Filament\Resources\SubscriptionResource\Tables\SubscriptionTable;
use Modules\Subscription\Models\Subscription;

/**
 * Les abonnements proposés (table `subscriptions`, décision 2026-12-04-formules-abonnement) : par type (offre,
 * partenaire) et par pays, leur durée en mois et leur prix, réglés ici ; l'app les propose dans l'écran « Prolonger ».
 */
class SubscriptionResource extends AbstractResource
{
    protected static ?string $model = Subscription::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): ?string
    {
        return __('subscription::subscription.navigation_group');
    }

    public static function getModelLabel(): string
    {
        return __('subscription::subscription.plans.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('subscription::subscription.plans.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return SubscriptionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SubscriptionTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscriptions::route('/'),
            'create' => CreateSubscription::route('/create'),
            'edit' => EditSubscription::route('/{record}/edit'),
        ];
    }
}
