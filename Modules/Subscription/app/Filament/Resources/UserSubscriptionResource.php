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
use Modules\Subscription\Support\SubscriptionMessages;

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

    /**
     * Le nombre d'abonnements à traiter : en attente de paiement, ou dont le dernier message vient du propriétaire
     * (décision 2026-12-04-messages-sans-reponse), chacun compté une fois.
     */
    public static function getNavigationBadge(): ?string
    {
        $pending = UserSubscription::query()->where('status', SubscriptionStatusEnum::PENDING)->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
        $count = count(array_unique([...$pending, ...SubscriptionMessages::awaitingReplyIds()]));

        return $count === 0 ? null : (string) $count;
    }

    /** « 2 en attente de paiement, 1 message sans réponse ». */
    public static function getNavigationBadgeTooltip(): ?string
    {
        $pending = UserSubscription::query()->where('status', SubscriptionStatusEnum::PENDING)->count();
        $awaiting = count(SubscriptionMessages::awaitingReplyIds());

        return implode(', ', array_filter([
            $pending > 0 ? trans_choice('subscription::subscription.badge.pending', $pending, ['count' => $pending]) : null,
            $awaiting > 0 ? trans_choice('subscription::subscription.badge.awaiting', $awaiting, ['count' => $awaiting]) : null,
        ])) ?: null;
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
