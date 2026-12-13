<?php

namespace Modules\Subscription\Filament\Resources\SubscriptionResource\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Location\Models\Country;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Support\SubscribableTypes;

/** Les abonnements proposés, par type, pays et durée ; filtres par type et par pays. */
abstract class SubscriptionTable
{
    public static function configure(Table $table): Table
    {
        $locale = app()->getLocale();
        $types = collect(app(SubscribableTypes::class)->keys())->mapWithKeys(fn (string $type): array => [$type => __('subscription::subscription.types.'.$type)])->all();

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('country'))
            ->defaultSort(fn ($query) => $query->orderBy('type')->orderBy('country_id')->orderBy('months'))
            ->columns([
                TextColumn::make('type')
                    ->label(__('subscription::subscription.plans.type'))
                    ->formatStateUsing(fn (string $state): string => $types[$state] ?? $state),
                TextColumn::make('country.name')
                    ->label(__('subscription::subscription.plans.country'))
                    ->state(fn (Subscription $record): string => (string) $record->country?->getTranslation('name', $locale)),
                TextColumn::make('months')
                    ->label(__('subscription::subscription.plans.months'))
                    ->formatStateUsing(fn (int $state): string => trans_choice('subscription::subscription.months', $state, ['count' => $state])),
                TextColumn::make('price')
                    ->label(__('subscription::subscription.plans.price'))
                    ->state(fn (Subscription $record): string => $record->priceLabel($locale)),
                IconColumn::make('active')
                    ->label(__('subscription::subscription.plans.active'))
                    ->boolean(),
                IconColumn::make('once_per_target')
                    ->label(__('subscription::subscription.plans.once_per_target_short'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('subscription::subscription.plans.type'))
                    ->options($types),
                SelectFilter::make('country_id')
                    ->label(__('subscription::subscription.plans.country'))
                    ->relationship('country', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Country $record): string => (string) $record->getTranslation('name', $locale)),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
