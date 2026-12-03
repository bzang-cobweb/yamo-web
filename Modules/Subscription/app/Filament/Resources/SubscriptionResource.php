<?php

namespace Modules\Subscription\Filament\Resources;

use App\Filament\AbstractResource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Filament\Resources\SubscriptionResource\Pages\ListSubscriptions;
use Modules\Subscription\Filament\Resources\SubscriptionResource\Tables\SubscriptionTable;
use Modules\Subscription\Models\Subscription;

/**
 * Les abonnements (décision 2026-12-03-abonnements) : chaque « Prolonger » d'une offre ou d'un partenaire. L'équipe
 * retrouve un paiement reçu par sa référence, puis le valide (l'affichage est prolongé) ou le refuse (avec un motif) ;
 * le propriétaire est prévenu. Le nombre en attente est dans le menu.
 */
class SubscriptionResource extends AbstractResource
{
    protected static ?string $model = Subscription::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): ?string
    {
        return __('subscription::subscription.navigation_group');
    }

    public static function getModelLabel(): string
    {
        return __('subscription::subscription.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('subscription::subscription.plural');
    }

    /** Le nombre d'abonnements en attente de paiement, à traiter. */
    public static function getNavigationBadge(): ?string
    {
        $count = Subscription::query()->where('status', SubscriptionStatusEnum::PENDING)->count();

        return $count === 0 ? null : (string) $count;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return SubscriptionTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscriptions::route('/'),
        ];
    }
}
