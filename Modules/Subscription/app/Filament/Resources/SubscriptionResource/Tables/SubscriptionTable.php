<?php

namespace Modules\Subscription\Filament\Resources\SubscriptionResource\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Location\Models\Country;
use Modules\Subscription\Filament\Resources\SubscriptionResource\Schemas\SubscriptionForm;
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
            ->defaultSort(fn ($query) => $query->orderBy('type')->orderBy('country_id')->orderBy('months')->orderBy('max_items'))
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
                // Le nombre d'offres d'un pack (contrat 2026-12-14-abonnements-packs) ; un partenaire, rien.
                TextColumn::make('max_items')
                    ->label(__('subscription::subscription.pack.max_items'))
                    ->state(fn (Subscription $record): ?int => SubscriptionForm::isPacked($record->type) ? $record->max_items : null),
                TextColumn::make('price')
                    ->label(__('subscription::subscription.plans.price'))
                    ->state(fn (Subscription $record): string => $record->priceLabel($locale)),
                IconColumn::make('active')
                    ->label(__('subscription::subscription.plans.active'))
                    ->boolean(),
                // « Du 1 janv. 2027 au 31 mars 2027 », « À partir du … », « Jusqu'au … » ; sans dates, rien (décision
                // 2026-12-14-formule-periode).
                TextColumn::make('expires_at')
                    ->label(__('subscription::subscription.plans.period'))
                    ->state(fn (Subscription $record): ?string => $record->periodLabel($locale))
                    ->placeholder('—'),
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
