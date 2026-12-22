<?php

namespace Modules\Subscription\Filament\Resources\SubscriptionPackResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\Tables\UserSubscriptionTable;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * Les abonnements d'un pack, son achat puis ses prolongations, sur sa fiche : la table « Abonnements membres » sans ce qui
 * parle du pack ; une ligne ouvre la fiche de l'abonnement, où son paiement se valide.
 */
class SubscriptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'subscriptions';

    public function table(Table $table): Table
    {
        return UserSubscriptionTable::configure($table, withPack: false)->recordTitleAttribute('reference');
    }

    /** « Abonnements (3) ». */
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        /** @var SubscriptionPack $ownerRecord */
        return __('subscription::subscription.plural').' ('.$ownerRecord->subscriptions()->count().')';
    }

    public static function getModelLabel(): string
    {
        return __('subscription::subscription.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('subscription::subscription.plural');
    }
}
