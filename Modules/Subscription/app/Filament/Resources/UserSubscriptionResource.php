<?php

namespace Modules\Subscription\Filament\Resources;

use App\Filament\AbstractResource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\InfoLists\UserSubscriptionInfolist;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\Pages\ListUserSubscriptions;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\Pages\ViewUserSubscription;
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

    protected static ?string $recordTitleAttribute = 'reference';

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

    /** Le nombre d'abonnements en attente de paiement ; les messages se comptent sur « Packs ». */
    public static function getNavigationBadge(): ?string
    {
        $pending = self::pendingCount();

        return $pending === 0 ? null : (string) $pending;
    }

    /** « 2 en attente de paiement ». */
    public static function getNavigationBadgeTooltip(): ?string
    {
        $pending = self::pendingCount();

        return $pending === 0 ? null : trans_choice('subscription::subscription.badge.pending', $pending, ['count' => $pending]);
    }

    private static function pendingCount(): int
    {
        return UserSubscription::query()->where('status', SubscriptionStatusEnum::PENDING)->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        return UserSubscriptionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UserSubscriptionTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUserSubscriptions::route('/'),
            'view' => ViewUserSubscription::route('/{record}'),
        ];
    }
}
