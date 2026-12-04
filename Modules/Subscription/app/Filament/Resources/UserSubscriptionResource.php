<?php

namespace Modules\Subscription\Filament\Resources;

use App\Filament\AbstractResource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\Pages\ListUserSubscriptions;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\Tables\UserSubscriptionTable;
use Modules\Subscription\Models\UserSubscription;

/**
 * Les abonnements (décision 2026-12-03-abonnements) : chaque « Prolonger » d'une offre ou d'un partenaire. L'équipe
 * retrouve un paiement reçu par sa référence, puis le valide (l'affichage est prolongé) ou le refuse (avec un motif) ;
 * le propriétaire est prévenu. Le nombre en attente est dans le menu.
 */
class UserSubscriptionResource extends AbstractResource
{
    protected static ?string $model = UserSubscription::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 20;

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
        return __('subscription::subscription.user_plural');
    }

    /** Le nombre d'abonnements en attente de paiement, à traiter. */
    public static function getNavigationBadge(): ?string
    {
        $count = UserSubscription::query()->where('status', SubscriptionStatusEnum::PENDING)->count();

        return $count === 0 ? null : (string) $count;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return UserSubscriptionTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUserSubscriptions::route('/'),
        ];
    }
}
