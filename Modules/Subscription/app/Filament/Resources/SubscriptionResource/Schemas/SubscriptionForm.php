<?php

namespace Modules\Subscription\Filament\Resources\SubscriptionResource\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;
use Modules\Location\Models\Country;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * Un abonnement proposé (décision 2026-12-04-formules-abonnement) : pour quoi (offre, partenaire), son pays, sa durée en
 * mois, son prix dans la devise du pays (0 : gratuit), proposé ou non, une seule fois par cible ou non. Une seule durée
 * par type et par pays.
 */
abstract class SubscriptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('type')
                    ->label(__('subscription::subscription.plans.type'))
                    ->options(collect(app(SubscribableTypes::class)->keys())->mapWithKeys(fn (string $type): array => [$type => __('subscription::subscription.types.'.$type)])->all())
                    ->required(),
                Select::make('country_id')
                    ->label(__('subscription::subscription.plans.country'))
                    ->relationship('country', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Country $record): string => (string) $record->getTranslation('name', app()->getLocale()))
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('months')
                    ->label(__('subscription::subscription.plans.months'))
                    ->integer()
                    ->minValue(1)
                    ->maxValue(60)
                    ->required()
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, callable $get): Unique => $rule->where('type', $get('type'))->where('country_id', $get('country_id')))
                    ->validationMessages(['unique' => __('subscription::subscription.plans.unique')]),
                TextInput::make('price')
                    ->label(__('subscription::subscription.plans.price'))
                    ->helperText(__('subscription::subscription.plans.help_price'))
                    ->integer()
                    ->minValue(0)
                    ->maxValue(100000000)
                    ->default(0)
                    ->required(),
                Toggle::make('active')
                    ->label(__('subscription::subscription.plans.active'))
                    ->helperText(__('subscription::subscription.plans.help_active'))
                    ->default(true),
                // Une seule fois par offre ou partenaire (décision 2026-12-13-formule-une-seule-fois).
                Toggle::make('once_per_target')
                    ->label(__('subscription::subscription.plans.once_per_target'))
                    ->helperText(__('subscription::subscription.plans.help_once_per_target'))
                    ->default(false),
            ]);
    }
}
