<?php

namespace Modules\Subscription\Filament\Resources\SubscriptionResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;
use Modules\Location\Models\Country;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * Un abonnement proposé (décision 2026-12-04-formules-abonnement) : pour quoi (offre, partenaire), son pays, sa durée en
 * mois, pour une offre son nombre d'offres (contrat 2026-12-14-abonnements-packs), son prix dans la devise du pays
 * (0 : gratuit), proposé ou non, une seule fois par cible ou non. Une seule durée par type, pays et nombre d'offres.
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
                    // Le nombre d'offres n'apparaît que pour un type en packs.
                    ->live()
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
                    ->default(1)
                    // Un pack d'offres payant dure un mois ; un pack à 0 dit ses mois (décisions 2026-12-14-packs-mensuels et
                    // 2026-12-14-pack-gratuit-en-mois).
                    ->visible(fn (callable $get): bool => self::hasMonths($get('type'), $get('price')))
                    ->required(fn (callable $get): bool => self::hasMonths($get('type'), $get('price')))
                    ->dehydratedWhenHidden()
                    ->dehydrateStateUsing(fn (mixed $state, callable $get): int => self::hasMonths($get('type'), $get('price')) ? max(1, (int) $state) : 1)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, callable $get): Unique => self::sameKind($rule, $get)->where('type', $get('type'))->where('country_id', $get('country_id'))->where('max_items', self::isPacked($get('type')) ? max(1, (int) $get('max_items')) : 1))
                    ->validationMessages(['unique' => __('subscription::subscription.plans.unique')]),
                // Le nombre d'offres d'un pack (contrat 2026-12-14-abonnements-packs) ; 1 pour un type qui n'est pas en
                // packs (un partenaire).
                TextInput::make('max_items')
                    ->label(__('subscription::subscription.pack.max_items'))
                    ->helperText(__('subscription::subscription.pack.help_max_items'))
                    ->integer()
                    ->minValue(1)
                    ->maxValue(1000)
                    ->default(1)
                    ->required()
                    ->visible(fn (callable $get): bool => self::isPacked($get('type')))
                    ->dehydratedWhenHidden()
                    ->dehydrateStateUsing(fn (mixed $state, callable $get): int => self::isPacked($get('type')) ? max(1, (int) $state) : 1)
                    // Un seul pack par nombre d'offres, durée, type et pays (la durée d'un pack payant, cachée, vaut 1).
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, callable $get): Unique => self::sameKind($rule, $get)->where('type', $get('type'))->where('country_id', $get('country_id'))->where('months', self::hasMonths($get('type'), $get('price')) ? max(1, (int) $get('months')) : 1))
                    ->validationMessages(['unique' => __('subscription::subscription.plans.unique')]),
                TextInput::make('price')
                    ->label(__('subscription::subscription.plans.price'))
                    ->helperText(__('subscription::subscription.plans.help_price'))
                    ->integer()
                    ->minValue(0)
                    ->maxValue(100000000)
                    ->default(0)
                    // À 0, un pack d'offres dit ses mois.
                    ->live(onBlur: true)
                    ->required(),
                Toggle::make('active')
                    ->label(__('subscription::subscription.plans.active'))
                    ->helperText(__('subscription::subscription.plans.help_active'))
                    ->default(true),
                // Sa période : proposée à partir du (obligatoire), jusqu'au compris ; sans fin, sans limite (décision
                // 2026-12-14-formule-periode).
                DatePicker::make('starts_at')
                    ->label(__('subscription::subscription.plans.starts_at'))
                    ->helperText(__('subscription::subscription.plans.help_period'))
                    ->native(false)
                    ->default(fn (): string => today()->toDateString())
                    ->required(),
                // Vide : sans fin, proposée sans limite.
                DatePicker::make('expires_at')
                    ->label(__('subscription::subscription.plans.expires_at'))
                    ->helperText(__('subscription::subscription.plans.help_expires_at'))
                    ->native(false)
                    ->afterOrEqual('starts_at'),
                // Une seule fois par offre ou partenaire (décision 2026-12-13-formule-une-seule-fois).
                Toggle::make('once_per_target')
                    ->label(__('subscription::subscription.plans.once_per_target'))
                    ->helperText(__('subscription::subscription.plans.help_once_per_target'))
                    ->default(false),
            ]);
    }

    /**
     * Une formule gratuite et une payante peuvent avoir la même durée (l'essai et l'abonnement, décision
     * 2026-12-14-seeder-partenaires) : l'unicité se vérifie parmi celles du même genre.
     */
    private static function sameKind(Unique $rule, callable $get): Unique
    {
        return (int) $get('price') === 0 ? $rule->where('price', 0) : $rule->where(fn ($query) => $query->where('price', '>', 0));
    }

    /** La durée se règle-t-elle ? Pour un partenaire toujours ; pour un pack d'offres, seulement à 0 (un pack gratuit). */
    public static function hasMonths(mixed $type, mixed $price): bool
    {
        return ! self::isPacked($type) || (int) $price === 0;
    }

    /** Le type `$type` est-il en packs (une offre) ? */
    /**
     * Un type en packs de plusieurs places : son nombre d'annonces se règle. Une mise en avant est toujours d'une annonce,
     * comme l'abonnement d'un partenaire (décision 2026-12-18-mise-en-avant-comme-abonnement-partenaire).
     */
    public static function isPacked(mixed $type): bool
    {
        return app(SubscribableTypes::class)->isPacked($type) && ! app(SubscribableTypes::class)->isPromotion(is_string($type) ? $type : null);
    }
}
