<?php

namespace Modules\Subscription\Filament\Resources\SubscriptionPackResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\SubscriptionPackDays;

/** « Jours ajoutés » par l'équipe, s'il y en a (contrat 2026-12-23-ajouter-des-jours-a-un-pack) : se lit, ne se modifie pas. */
class AddedDaysRelationManager extends RelationManager
{
    protected static string $relationship = 'addedDays';

    /** Qui voit le pack ; sans jours ajoutés, pas d'onglet. */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        /** @var SubscriptionPack $ownerRecord */
        return (bool) Auth::user()?->can('view', $ownerRecord) && $ownerRecord->addedDays()->exists();
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('author'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('subscription::subscription.days.date'))->isoDateTime('lll'),
                TextColumn::make('days')->label(__('subscription::subscription.days.field')),
                TextColumn::make('period')
                    ->label(__('subscription::subscription.days.ends'))
                    ->state(fn (SubscriptionPackDays $record): string => $record->previous_end->copy()->locale(app()->getLocale())->isoFormat('ll').' → '.$record->new_end->copy()->locale(app()->getLocale())->isoFormat('ll')),
                TextColumn::make('reason')->label(__('subscription::subscription.days.reason'))->wrap(),
                TextColumn::make('author')
                    ->label(__('subscription::subscription.days.by'))
                    ->state(fn (SubscriptionPackDays $record): ?string => $record->author?->getFilamentName())
                    ->placeholder('—'),
            ]);
    }

    /** « Jours ajoutés (2) ». */
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        /** @var SubscriptionPack $ownerRecord */
        return __('subscription::subscription.days.title').' ('.$ownerRecord->addedDays()->count().')';
    }

    public static function getPluralModelLabel(): string
    {
        return __('subscription::subscription.days.title');
    }
}
