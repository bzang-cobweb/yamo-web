<?php

namespace Modules\Subscription\Filament\Resources\SubscriptionPackResource\Tables;

use App\Filament\TeamMessages;
use Bza\Form\Support\ContainsSearch;
use Bza\Form\Support\Locales;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Location\Models\Country;
use Modules\Subscription\Contracts\OwnsPack;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource;
use Modules\Subscription\Forms\SubscriptionMessageForm;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\SubscribableTypes;
use Modules\Subscription\Support\SubscriptionMessages;

/**
 * Les packs, le plus récent en tête ; recherche par nom et par membre ; une ligne ouvre sa fiche, « Messages » sa
 * conversation avec l'équipe (contrat 2026-12-22-page-packs-back-office).
 */
abstract class SubscriptionPackTable
{
    private const STATES = ['running', 'awaiting_payment', 'refused', 'ended', 'paused'];

    public static function configure(Table $table): Table
    {
        $locale = app()->getLocale();

        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withMembersCount()->withCount('subscriptions')->with(['user', 'latestPeriod']))
            ->columns([
                TextColumn::make('name')
                    ->label(__('subscription::subscription.fields.name'))
                    ->state(fn (SubscriptionPack $record): string => $record->displayLabel($locale))
                    ->searchable(query: fn (Builder $query, string $search): Builder => self::searchName($query, $search))
                    ->weight('bold')
                    ->wrap(),
                TextColumn::make('type')
                    ->label(__('subscription::subscription.fields.type'))
                    ->state(fn (SubscriptionPack $record): string => self::typeName($record->type)),
                TextColumn::make('user.name')
                    ->label(__('subscription::subscription.fields.member'))
                    ->state(fn (SubscriptionPack $record): ?string => $record->user?->getFilamentName())
                    ->searchable(['name', 'first_name', 'last_name', 'email'])
                    ->placeholder('—'),
                TextColumn::make('places')
                    ->label(__('subscription::subscription.pack.admin.places'))
                    ->state(fn (SubscriptionPack $record): ?string => self::placesLabel($record, $locale, (int) $record->members_count))
                    ->placeholder('—'),
                TextColumn::make('state')
                    ->label(__('subscription::subscription.pack.admin.state'))
                    ->badge()
                    ->state(fn (SubscriptionPack $record): array => array_keys(self::states($record, $locale)))
                    ->color(fn (string $state, SubscriptionPack $record): string => self::states($record, $locale)[$state] ?? 'gray'),
                TextColumn::make('subscriptions_count')
                    ->label(__('subscription::subscription.plural')),
                TextColumn::make('created_at')
                    ->label(__('subscription::subscription.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                // Son dernier message, même lu, vient de son détenteur (décision 2026-12-04-messages-sans-reponse).
                Filter::make('unanswered')
                    ->label(__('subscription::subscription.message.awaiting_filter'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereKey(SubscriptionMessages::unansweredPackIds())),
                SelectFilter::make('state')
                    ->label(__('subscription::subscription.pack.admin.state'))
                    ->options(collect(self::STATES)->mapWithKeys(fn (string $state): array => [$state => __('subscription::subscription.pack.'.$state)])->all())
                    ->query(fn (Builder $query, array $data): Builder => self::inState($query, $data['value'] ?? null)),
                SelectFilter::make('type')
                    ->label(__('subscription::subscription.fields.type'))
                    ->options(fn (): array => SubscriptionPack::query()->distinct()->pluck('type')
                        ->mapWithKeys(fn (string $type): array => [$type => self::typeName($type)])
                        ->sort()
                        ->all()),
                // Les pays qui ont un pack, même désactivés depuis (« ajouter filtre pays dans packs »).
                SelectFilter::make('country_id')
                    ->label(__('subscription::subscription.plans.country'))
                    ->options(fn (): array => Country::query()
                        ->whereIn('id', SubscriptionPack::query()->select('country_id'))
                        ->get()
                        ->mapWithKeys(fn (Country $country): array => [$country->getKey() => $country->label()])
                        ->sort()
                        ->all()),
                SelectFilter::make('user_id')
                    ->label(__('subscription::subscription.fields.member'))
                    ->searchable()
                    // Les siens, et ceux des partenaires qu'il administre (décision 2026-12-22-abonnement-au-partenaire).
                    ->options(fn (): array => SubscriptionPack::managerOptions())
                    ->query(fn (Builder $query, array $data): Builder => ($user = User::withTrashed()->find($data['value'] ?? null)) === null ? $query : $query->managedBy($user)),
            ])
            ->recordUrl(fn (SubscriptionPack $record): string => SubscriptionPackResource::getUrl('view', ['record' => $record]))
            ->recordActions([self::messagesAction()]);
    }

    /**
     * Ce que contient un pack : « Annonce », « Partenaire », « Annonce à la une »… comme à la page « Abonnements » ; pas « Pack », ils le
     * sont tous (« filtre type dans packs il y'a un filtre pack ??? »).
     */
    public static function typeName(string $type): string
    {
        return (string) __('subscription::subscription.types.'.$type);
    }

    /** « 3/5 annonces » pour un pack d'annonces ; un partenaire ou une mise en avant n'a qu'une place : `null`. */
    public static function placesLabel(SubscriptionPack $pack, string $locale, ?int $used = null): ?string
    {
        $types = app(SubscribableTypes::class);

        return $types->isPromotion($pack->type) || is_subclass_of($types->models()[$pack->type] ?? '', OwnsPack::class) ? null : $pack->occupiedLabel($locale, $used);
    }

    /**
     * Ses pastilles, celles de l'app, et « En pause » quand son compte est suspendu : chacune avec sa couleur.
     *
     * @return array<string, string>
     */
    public static function states(SubscriptionPack $pack, string $locale): array
    {
        $states = collect($pack->stateTags($locale))->mapWithKeys(fn (array $tag): array => [$tag['label'] => $tag['tone'] === 'neutral' ? 'gray' : $tag['tone']])->all();
        $paused = $pack->pausedLabel($locale);

        return $paused === null ? $states : [...$states, $paused => 'warning'];
    }

    /**
     * « Messages » : toute la conversation du pack avec l'équipe, dans un panneau à droite, chaque ligne avec la référence de
     * l'abonnement dont elle parle ; la réponse va au plus récent.
     */
    public static function messagesAction(): Action
    {
        $action = Action::make('messages')
            ->label(fn (SubscriptionPack $record): string => TeamMessages::label((string) __('subscription::subscription.message.list'), SubscriptionMessages::unread($record)))
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color(fn (SubscriptionPack $record): string => SubscriptionMessages::unread($record) > 0 ? 'warning' : 'gray')
            ->visible(fn (SubscriptionPack $record): bool => (bool) Auth::user()?->can('reply', $record))
            ->modalHeading(fn (SubscriptionPack $record): string => __('subscription::subscription.message.list').' · '.$record->displayLabel(app()->getLocale()))
            ->modalSubmitActionLabel(__('subscription::subscription.message.reply'))
            ->action(function (SubscriptionPack $record, array $data): void {
                $user = Auth::user();
                $latest = $record->latestSubscription();
                if (! $user instanceof User || $latest === null) {
                    return;
                }
                app(SubscriptionService::class)->message($latest, $user, (string) $data['reply'], fromTeam: true);
                Notification::make()->title(__('subscription::subscription.message.replied'))->success()->send();
            });

        return TeamMessages::configure(
            $action,
            fn (SubscriptionPack $record): string => self::history($record),
            fn (SubscriptionPack $record): array => [$record->conversation(Conversation::TOPIC_SUBSCRIPTION)],
            (string) __('subscription::subscription.message.reply_field'),
            null,
            SubscriptionMessageForm::MAX_LENGTH,
        );
    }

    /** « 4 déc. 2026 10:30 · Awa — Message · ABO-123 », puis le texte, en HTML échappé ; l'équipe : « Stay ». */
    private static function history(SubscriptionPack $pack): string
    {
        $lines = $pack->conversation(Conversation::TOPIC_SUBSCRIPTION)?->messages()->with('user')->get() ?? collect();
        if ($lines->isEmpty()) {
            return e((string) __('subscription::subscription.message.none'));
        }
        $references = $pack->subscriptions()->pluck('reference', 'id');
        // « Awa Ngono (Membre) » : l'équipe sait si celui qui écrit décide pour le partenaire.
        $roles = $lines->pluck('user')->filter()->unique('id')->mapWithKeys(fn (User $user): array => [$user->getKey() => $pack->subscriptionRoleLabel($user)]);

        return $lines->map(function (ConversationMessage $line) use ($pack, $references, $roles): string {
            // Une étape : la demande vient du membre, sa validation ou son refus de l'équipe.
            $fromTeam = $line->isEvent() ? $line->event !== 'requested' : SubscriptionMessages::isFromTeam($line);
            $author = $fromTeam ? (string) config('app.name') : (string) ($line->user?->getFilamentName() ?? '').(($role = $roles[$line->user_id] ?? null) === null ? '' : ' ('.$role.')');
            $when = $line->created_at?->copy()->locale(app()->getLocale())->isoFormat('lll') ?? '';
            $about = implode(' · ', array_filter([$pack->conversationStepLabel($line), $references[(int) (((array) $line->data)['subscription_id'] ?? 0)] ?? null]));
            $text = trim((string) $pack->conversationStepText($line));

            return '<p><strong>'.e(trim($when.' · '.$author, ' ·')).'</strong> — '.e($about).($text === '' ? '' : '<br>'.nl2br(e($text))).'</p>';
        })->implode('');
    }

    /**
     * Par le nom donné au pack ; celui d'un partenaire, par le nom du partenaire, dans toutes ses langues.
     *
     * @param  Builder<SubscriptionPack>  $query
     * @return Builder<SubscriptionPack>
     */
    private static function searchName(Builder $query, string $search): Builder
    {
        $types = app(SubscribableTypes::class);

        return $query->where(function (Builder $group) use ($types, $search): void {
            ContainsSearch::orWhere($group, ['name'], $search);
            foreach ($types->models() as $type => $model) {
                if ($types->isPromotion($type) || ! is_subclass_of($model, OwnsPack::class)) {
                    continue;
                }
                $owners = $model::query()->select($types->column($type))->whereNotNull($types->column($type))
                    ->where(fn (Builder $names) => ContainsSearch::orWhere($names, array_map(fn (string $locale): string => 'name->'.$locale, Locales::values()), $search));
                $group->orWhereIn($group->qualifyColumn('id'), $owners);
            }
        });
    }

    /**
     * @param  Builder<SubscriptionPack>  $query
     * @return Builder<SubscriptionPack>
     */
    private static function inState(Builder $query, ?string $state): Builder
    {
        $pending = fn (Builder $subscriptions): Builder => $subscriptions->where('status', SubscriptionStatusEnum::PENDING);

        return match ($state) {
            'running' => $query->running(),
            'awaiting_payment' => $query->whereHas('subscriptions', $pending),
            'refused' => $query->whereNull('expires_at')->whereDoesntHave('subscriptions', $pending),
            'ended' => $query->whereDate('expires_at', '<', today())->whereDoesntHave('subscriptions', $pending),
            // Comme `pausedSince()` : il courait quand son compte a été suspendu ; un partenaire ne s'arrête pas.
            'paused' => $query
                ->whereNotIn('type', array_keys(array_filter(app(SubscribableTypes::class)->models(), fn (string $model): bool => is_subclass_of($model, OwnsPack::class))))
                ->whereNotNull('starts_at')
                ->whereHas('user', fn (Builder $user): Builder => $user->whereNotNull('suspended_at')->whereRaw('date(suspended_at) <= date(subscription_packs.expires_at)')),
            default => $query,
        };
    }
}
