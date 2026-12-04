<?php

namespace Modules\Subscription\Filament\Resources\UserSubscriptionResource\Tables;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Modules\Auth\Models\User;
use Modules\Subscription\Enums\PaymentMethodEnum;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Services\SubscriptionService;

/**
 * Les abonnements, le plus récent en tête, en attente d'abord à l'ouverture ; recherche par référence. Sur une ligne en
 * attente : « Valider le paiement » (moyen, référence de la transaction) et « Refuser » (motif).
 */
abstract class UserSubscriptionTable
{
    public static function configure(Table $table): Table
    {
        $locale = app()->getLocale();

        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['subscribable', 'user', 'processor']))
            ->columns([
                TextColumn::make('reference')
                    ->label(__('subscription::subscription.fields.reference'))
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('type')
                    ->label(__('subscription::subscription.fields.type'))
                    ->state(fn (UserSubscription $record): string => self::typeLabel($record)),
                TextColumn::make('subscribable')
                    ->label(__('subscription::subscription.fields.subscribable'))
                    ->state(fn (UserSubscription $record): string => $record->target()?->subscriptionTitle($locale) ?? '—')
                    ->wrap(),
                TextColumn::make('user.name')
                    ->label(__('subscription::subscription.fields.user'))
                    ->state(fn (UserSubscription $record): ?string => $record->user?->getFilamentName())
                    ->placeholder('—'),
                TextColumn::make('amount')
                    ->label(__('subscription::subscription.fields.amount'))
                    ->state(fn (UserSubscription $record): string => $record->formattedAmount($locale)),
                TextColumn::make('months')
                    ->label(__('subscription::subscription.fields.months'))
                    ->formatStateUsing(fn (int $state): string => trans_choice('subscription::subscription.months', $state, ['count' => $state])),
                TextColumn::make('status')
                    ->label(__('subscription::subscription.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (SubscriptionStatusEnum $state): string => $state->label())
                    ->color(fn (SubscriptionStatusEnum $state): string => $state->color()),
                TextColumn::make('expires_at')
                    ->label(__('subscription::subscription.fields.period'))
                    ->state(fn (UserSubscription $record): ?string => $record->starts_at === null || $record->expires_at === null ? null : $record->starts_at->isoFormat('ll').' → '.$record->expires_at->isoFormat('ll'))
                    ->placeholder('—'),
                TextColumn::make('payment_reference')
                    ->label(__('subscription::subscription.fields.payment_reference'))
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(__('subscription::subscription.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('processed_at')
                    ->label(__('subscription::subscription.fields.processed_at'))
                    ->dateTime()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('subscription::subscription.fields.status'))
                    ->options(collect(SubscriptionStatusEnum::cases())->mapWithKeys(fn (SubscriptionStatusEnum $status): array => [$status->value => $status->label()])->all())
                    ->default(SubscriptionStatusEnum::PENDING->value),
            ])
            ->recordActions([
                Action::make('validate')
                    ->label(__('subscription::subscription.actions.validate'))
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (UserSubscription $record): bool => $record->isPending() && (bool) Auth::user()?->can('update', $record))
                    ->modalDescription(__('subscription::subscription.actions.validate_confirm'))
                    ->schema([
                        Select::make('payment_method')
                            ->label(__('subscription::subscription.fields.payment_method'))
                            ->options(collect(PaymentMethodEnum::cases())->mapWithKeys(fn (PaymentMethodEnum $method): array => [$method->value => $method->label()])->all())
                            ->required(),
                        TextInput::make('payment_reference')
                            ->label(__('subscription::subscription.fields.payment_reference'))
                            ->helperText(__('subscription::subscription.help.payment_reference'))
                            ->maxLength(100),
                    ])
                    ->action(function (UserSubscription $record, array $data): void {
                        $user = Auth::user();
                        app(SubscriptionService::class)->validate(
                            $record,
                            $user instanceof User ? $user : null,
                            PaymentMethodEnum::from((string) $data['payment_method']),
                            ($data['payment_reference'] ?? null) ?: null,
                        );
                        Notification::make()->title(__('subscription::subscription.actions.validated'))->success()->send();
                    }),
                Action::make('refuse')
                    ->label(__('subscription::subscription.actions.refuse'))
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->visible(fn (UserSubscription $record): bool => $record->isPending() && (bool) Auth::user()?->can('update', $record))
                    ->schema([
                        Textarea::make('refusal_reason')
                            ->label(__('subscription::subscription.fields.refusal_reason'))
                            ->helperText(__('subscription::subscription.help.refusal_reason'))
                            ->required()
                            ->maxLength(500)
                            ->rows(3),
                    ])
                    ->action(function (UserSubscription $record, array $data): void {
                        $user = Auth::user();
                        app(SubscriptionService::class)->refuse($record, $user instanceof User ? $user : null, (string) $data['refusal_reason']);
                        Notification::make()->title(__('subscription::subscription.actions.refused'))->success()->send();
                    }),
            ]);
    }

    /** « Offre » ou « Partenaire », d'après le modèle de ce qui s'abonne. */
    private static function typeLabel(UserSubscription $record): string
    {
        $type = strtolower(class_basename($record->subscribable_type));
        $key = 'subscription::subscription.types.'.$type;

        return __($key) === $key ? class_basename($record->subscribable_type) : (string) __($key);
    }
}
