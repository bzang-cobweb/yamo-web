<?php

namespace Modules\Subscription\Filament\Resources\UserSubscriptionResource\Tables;

use App\Filament\TeamMessages;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Subscription\Enums\PaymentMethodEnum;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource;
use Modules\Subscription\Forms\SubscriptionMessageForm;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\SubscribableTypes;
use Modules\Subscription\Support\SubscriptionMessages;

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
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'processor', 'pack' => fn ($pack) => $pack->withMembersCount(), 'pack.user', 'pack.latestPeriod']))
            ->columns([
                TextColumn::make('reference')
                    ->label(__('subscription::subscription.fields.reference'))
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('type')
                    ->label(__('subscription::subscription.fields.type'))
                    ->state(fn (UserSubscription $record): string => self::typeLabel($record)),
                // Son nom : celui du pack (sinon « Pack 5 offres »), du partenaire (« liste abonnements membre et détail afficher
                // le nom »).
                TextColumn::make('name')
                    ->label(__('subscription::subscription.fields.name'))
                    ->state(fn (UserSubscription $record): string => self::targetName($record, $locale))
                    ->wrap(),
                // Les places de son pack, « 3/5 offres », sans les titres de ses offres (« elle doit juste indiquer x / x offres »).
                TextColumn::make('pack')
                    ->label(__('subscription::subscription.pack.members'))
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
                // Les messages sans réponse, quel que soit le statut (décision 2026-12-04-messages-sans-reponse).
                Filter::make('awaiting_reply')
                    ->label(__('subscription::subscription.message.awaiting_filter'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereKey(SubscriptionMessages::awaitingReplyIds() ?: [0])),
                SelectFilter::make('status')
                    ->label(__('subscription::subscription.fields.status'))
                    ->options(collect(SubscriptionStatusEnum::cases())->mapWithKeys(fn (SubscriptionStatusEnum $status): array => [$status->value => $status->label()])->all())
                    ->default(SubscriptionStatusEnum::PENDING->value),
                // Ce qui s'abonne (« Pack », « Partenaire »), parmi les types qui ont des abonnements (« rajouter le filtre par
                // type »).
                // Le type de son pack : « Pack » (des offres), « Partenaire » (décision 2026-12-16-achat-rattache-au-pack).
                SelectFilter::make('type')
                    ->label(__('subscription::subscription.fields.type'))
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
            // paiement, refuser »), « Messages » reste aussi sur la ligne (« conserver lien messages »).
            ->recordUrl(fn (UserSubscription $record): string => UserSubscriptionResource::getUrl('view', ['record' => $record]))
            ->recordActions([self::messagesAction()]);
    }

    /**
     * Ses messages, valider, refuser : en tête de sa fiche.
     *
     * @return array<int, Action>
     */
    public static function actions(): array
    {
        return [
            self::messagesAction(),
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

    /** L'historique de ses messages, en HTML échappé : « 4 déc. 2026 10:30 · Administrateur », puis le texte. */
    public static function history(UserSubscription $record): string
    {
        $messages = SubscriptionMessages::of($record)->get();
        if ($messages->isEmpty()) {
            return e(__('subscription::subscription.message.none'));
        }

        return $messages->map(function (ConversationMessage $message): string {
            $data = (array) $message->data;
            $author = ($data['from_team'] ?? false) === true
                ? (string) __('notification::notification.administrator')
                : (string) (User::query()->find($message->user_id)?->full_name ?? '');
            $when = $message->created_at?->copy()->locale(app()->getLocale())->isoFormat('lll') ?? '';

            return '<p><strong>'.e(trim($when.' · '.$author, ' ·')).'</strong><br>'.nl2br(e((string) $message->body)).'</p>';
        })->implode('');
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
        // Une mise en avant : « Pack À la une », « Pack En vedette dans la région » (contrat 2026-12-18-mise-en-avant-par-packs).
        if (app(SubscribableTypes::class)->isPromotion($type)) {
            return __('subscription::subscription.label').' '.__('subscription::subscription.types.'.$type);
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

    /** Ses messages et la réponse de l'équipe : sur sa ligne et en tête de sa fiche. */
    public static function messagesAction(): Action
    {
        // Ses messages et la réponse de l'équipe (décision 2026-12-04-messages-abonnement) : l'historique, du plus ancien au
        // plus récent, puis la réponse, envoyée au propriétaire dans le fil de l'abonnement.
        $action = Action::make('messages')
            ->label(fn (UserSubscription $record): string => TeamMessages::label((string) __('subscription::subscription.message.list'), SubscriptionMessages::pending($record)))
            ->icon('heroicon-o-chat-bubble-left-right')
            // Le dernier message vient du propriétaire : à répondre, en orange, avec une pastille (décision
            // 2026-12-04-messages-sans-reponse).
            ->color(fn (UserSubscription $record): string => SubscriptionMessages::isAwaitingReply($record) ? 'warning' : 'gray')
            ->badge(fn (UserSubscription $record): ?string => SubscriptionMessages::isAwaitingReply($record) ? (string) __('subscription::subscription.message.awaiting') : null)
            ->badgeColor('warning')
            ->visible(fn (UserSubscription $record): bool => (bool) Auth::user()?->can('reply', $record))
            ->modalHeading(fn (UserSubscription $record): string => __('subscription::subscription.message.list').' · '.$record->reference)
            ->modalSubmitActionLabel(__('subscription::subscription.message.reply'))
            ->action(function (UserSubscription $record, array $data): void {
                $user = Auth::user();
                if (! $user instanceof User) {
                    return;
                }
                app(SubscriptionService::class)->message($record, $user, (string) $data['reply'], fromTeam: true);
                Notification::make()->title(__('subscription::subscription.message.replied'))->success()->send();
            });

        // Dans un panneau à droite, la réponse en bas au-dessus de « Répondre » (`TeamMessages`).
        return TeamMessages::configure($action, fn (UserSubscription $record): string => self::history($record), fn (UserSubscription $record): array => [SubscriptionMessages::of($record)->first()?->conversation], (string) __('subscription::subscription.message.reply_field'), null, SubscriptionMessageForm::MAX_LENGTH);
    }
}
