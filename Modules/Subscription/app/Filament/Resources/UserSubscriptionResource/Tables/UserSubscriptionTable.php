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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\Auth\Models\User;
use Modules\Subscription\Enums\PaymentMethodEnum;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource;
use Modules\Subscription\Forms\SubscriptionMessageForm;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * Les abonnements, le plus récent en tête, en attente d'abord à l'ouverture ; recherche par référence. Sur une ligne en
 * attente : « Valider le paiement » (moyen, référence de la transaction) et « Refuser » (motif).
 */
abstract class UserSubscriptionTable
{
    /** `$withPack` faux, sur la fiche de son pack : sans ce qui parle du pack, tous les statuts. */
    public static function configure(Table $table, bool $withPack = true): Table
    {
        $locale = app()->getLocale();

        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'processor', 'pack' => fn ($pack) => $pack->withMembersCount(), 'pack.user', 'pack.latestPeriod']))
            ->columns([
                TextColumn::make('reference')
                    ->label(__('subscription::subscription.fields.reference'))
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('type')
                    ->label(__('subscription::subscription.fields.type'))
                    ->visible($withPack)
                    ->state(fn (UserSubscription $record): string => self::typeLabel($record)),
                // Son nom : celui du pack (sinon « Pack 5 offres »), du partenaire (« liste abonnements membre et détail afficher
                // le nom »).
                TextColumn::make('name')
                    ->label(__('subscription::subscription.fields.name'))
                    ->visible($withPack)
                    ->state(fn (UserSubscription $record): string => self::targetName($record, $locale))
                    ->wrap(),
                // Les places de son pack, « 3/5 offres », sans les titres de ses offres (« elle doit juste indiquer x / x offres »).
                TextColumn::make('pack')
                    ->label(__('subscription::subscription.pack.members'))
                    ->visible($withPack)
                    ->state(fn (UserSubscription $record): ?string => $record->pack?->occupiedLabel($locale, (int) $record->pack->members_count))
                    // Son compte est suspendu.
                    ->description(fn (UserSubscription $record): ?string => $record->pack?->pausedLabel($locale))
                    ->placeholder('—'),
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
                    ->state(fn (UserSubscription $record): ?string => $record->periodLabel($locale))
                    // Ses jours de suspension rendus.
                    ->description(fn (UserSubscription $record): ?string => $record->extendedUntilLabel($locale))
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
                    ->default($withPack ? SubscriptionStatusEnum::PENDING->value : null),
                // Ce qui s'abonne (« Pack », « Partenaire »), parmi les types qui ont des abonnements (« rajouter le filtre par
                // type »).
                // Le type de son pack : « Pack » (des offres), « Partenaire » (décision 2026-12-16-achat-rattache-au-pack).
                SelectFilter::make('type')
                    ->label(__('subscription::subscription.fields.type'))
                    ->visible($withPack)
                    ->options(fn (): array => SubscriptionPack::query()->whereHas('subscriptions')->distinct()->pluck('type')
                        ->mapWithKeys(fn (string $type): array => [$type => self::packTypeName($type)])
                        ->sort()
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null)
                        ? $query
                        : $query->whereIn('subscription_pack_id', SubscriptionPack::query()->select('id')->where('type', (string) $data['value']))),
                // Le membre qui détient le pack, parmi ceux qui en ont au moins un (« ajouter le filtre des membres »).
                SelectFilter::make('member')
                    ->label(__('subscription::subscription.fields.member'))
                    ->visible($withPack)
                    ->searchable()
                    ->options(fn (): array => User::query()
                        ->whereIn('id', SubscriptionPack::query()->select('user_id'))
                        ->get()
                        ->mapWithKeys(fn (User $user): array => [$user->getKey() => $user->getFilamentName()])
                        ->sort()
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null)
                        ? $query
                        : $query->whereIn('subscription_pack_id', SubscriptionPack::query()->select('id')->where('user_id', (int) $data['value']))),
            ])
            // Une ligne ouvre sa fiche ; valider et refuser sont en tête de sa fiche (« enlever les liens voir, valider le
            // paiement, refuser ») ; ses messages, sur la fiche de son pack (« retirer messages sur les abonnements »).
            ->recordUrl(fn (UserSubscription $record): string => UserSubscriptionResource::getUrl('view', ['record' => $record]));
    }

    /**
     * « Voir le pack », valider, refuser : en tête de sa fiche.
     *
     * @return array<int, Action>
     */
    public static function actions(): array
    {
        return [
            Action::make('pack')
                ->label(__('subscription::subscription.pack.admin.open'))
                ->icon('heroicon-o-archive-box')
                ->color('gray')
                ->visible(fn (UserSubscription $record): bool => self::packUrl($record) !== null)
                ->url(fn (UserSubscription $record): ?string => self::packUrl($record)),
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
                    // Un mot au propriétaire, dans son fil sous « Abonnement validé » : la référence de la transaction reste
                    // interne (« un abonnement validé avec un message, le message de l'admin ne s'affiche pas »).
                    Textarea::make('message')
                        ->label(__('subscription::subscription.fields.validation_message'))
                        ->helperText(__('subscription::subscription.help.validation_message'))
                        ->maxLength(SubscriptionMessageForm::MAX_LENGTH)
                        ->rows(3),
                ])
                ->action(function (UserSubscription $record, array $data): void {
                    $user = Auth::user();
                    app(SubscriptionService::class)->validate(
                        $record,
                        $user instanceof User ? $user : null,
                        PaymentMethodEnum::from((string) $data['payment_method']),
                        ($data['payment_reference'] ?? null) ?: null,
                    );
                    $message = trim((string) ($data['message'] ?? ''));
                    if ($message !== '' && $user instanceof User) {
                        app(SubscriptionService::class)->message($record, $user, $message, fromTeam: true);
                    }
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
        ];
    }

    /** Le nom de ce qui s'abonne : un pack, son nom (sinon « Pack 5 offres ») ; un partenaire, le sien. */
    public static function targetName(UserSubscription $record, string $locale): string
    {
        $target = $record->target();

        return $target instanceof SubscriptionPack ? $target->displayLabel($locale) : ($target?->subscriptionTitle($locale) ?? '—');
    }

    /** « Pack » ou « Partenaire », d'après le type de son pack. */
    public static function typeLabel(UserSubscription $record): string
    {
        return self::packTypeName((string) $record->pack?->type);
    }

    /** Un pack d'offres : « Pack » ; celui d'un partenaire : « Partenaire » (décision 2026-12-16-pack-partenaire). */
    public static function packTypeName(string $type): string
    {
        // Une mise en avant : « Annonce à la une », « Annonce en vedette dans la région », « Partenaire en vedette » (humain, 2026-12-22).
        if (app(SubscribableTypes::class)->isPromotion($type)) {
            return (string) __('subscription::subscription.types.'.$type);
        }

        return $type === 'offer' || $type === '' ? self::typeName(SubscriptionPack::class) : self::typeName((string) (app(SubscribableTypes::class)->models()[$type] ?? $type));
    }

    /** Le nom du type déclaré pour `$class` (`SubscribableTypes`) : « Pack », « Partenaire » ; inconnu, son nom de classe. */
    public static function typeName(string $class): string
    {
        $type = array_search($class, app(SubscribableTypes::class)->models(), true);
        $key = 'subscription::subscription.types.'.($type === false ? strtolower(class_basename($class)) : $type);

        return __($key) === $key ? class_basename($class) : (string) __($key);
    }

    /** La fiche de son pack, pour qui peut la voir. */
    public static function packUrl(UserSubscription $record): ?string
    {
        return $record->pack !== null && (bool) Auth::user()?->can('view', $record->pack) ? SubscriptionPackResource::getUrl('view', ['record' => $record->pack]) : null;
    }
}
