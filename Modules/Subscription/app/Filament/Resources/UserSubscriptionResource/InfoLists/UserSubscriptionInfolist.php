<?php

namespace Modules\Subscription\Filament\Resources\UserSubscriptionResource\InfoLists;

use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Subscription\Enums\PaymentMethodEnum;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\Tables\UserSubscriptionTable;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;

/**
 * La fiche d'un abonnement de membre (« faire une page de detail abonnement membre ») : ce qui s'abonne (un pack, son
 * détenteur et ses offres ; un partenaire), le paiement, son traitement ; « Voir le pack » en tête, où sont ses messages.
 */
abstract class UserSubscriptionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $locale = app()->getLocale();

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('subscription::subscription.label'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('reference')
                            ->label(__('subscription::subscription.fields.reference'))
                            ->copyable()
                            ->weight('bold'),
                        TextEntry::make('status')
                            ->label(__('subscription::subscription.fields.status'))
                            ->badge()
                            ->formatStateUsing(fn (SubscriptionStatusEnum $state): string => $state->label())
                            ->color(fn (SubscriptionStatusEnum $state): string => $state->color()),
                        // Son nom : celui du pack (sinon « Pack 5 offres »), du partenaire (« afficher le nom »).
                        TextEntry::make('name')
                            ->label(__('subscription::subscription.fields.name'))
                            ->state(fn (UserSubscription $record): string => UserSubscriptionTable::targetName($record, $locale))
                            // Vers la fiche de son pack, comme « Voir le pack » en tête.
                            ->url(fn (UserSubscription $record): ?string => UserSubscriptionTable::packUrl($record))
                            ->color(fn (UserSubscription $record): ?string => UserSubscriptionTable::packUrl($record) === null ? null : 'primary')
                            ->weight('bold'),
                        // « Pack » ou « Partenaire » ; un pack, sa taille : « Pack · Pack 5 offres ».
                        TextEntry::make('target')
                            ->label(__('subscription::subscription.fields.type'))
                            ->state(fn (UserSubscription $record): string => implode(' · ', array_filter([
                                UserSubscriptionTable::typeLabel($record),
                                // Un pack d'offres, sa taille ; celui d'un partenaire, rien de plus ; une mise en avant non plus : son type
                                // le dit déjà (« Abonnement En vedette dans la région », pas deux fois).
                                $record->target() instanceof SubscriptionPack && $record->target()->owner() === null && ! $record->target()->isPromotion() ? $record->target()->titleLabel($locale) : null,
                                // Son compte est suspendu.
                                $record->target() instanceof SubscriptionPack ? $record->target()->pausedLabel($locale) : null,
                            ]))),
                        // Le membre qui détient le pack ; celui d'un partenaire n'en a pas.
                        TextEntry::make('member')
                            ->label(__('subscription::subscription.fields.member'))
                            ->state(fn (UserSubscription $record): ?string => $record->target() instanceof SubscriptionPack ? $record->target()->user?->getFilamentName() : null)
                            // Vers sa fiche (« lien vers le membre »).
                            ->url(fn (UserSubscription $record): ?string => $record->target() instanceof SubscriptionPack ? self::userUrl($record->target()->user) : null)
                            ->color('primary')
                            ->visible(fn (UserSubscription $record): bool => $record->target() instanceof SubscriptionPack && ! $record->target()->isOwned()),
                        // Ses offres : « 3/5 offres », puis une offre par ligne, chacune vers sa fiche (« une offre par ligne et lien
                        // sur chaque offre »).
                        TextEntry::make('pack_members')
                            ->label(__('subscription::subscription.pack.members'))
                            ->state(fn (UserSubscription $record): ?string => ($pack = $record->target()) instanceof SubscriptionPack ? self::packOffers($pack, $locale) : null)
                            ->html()
                            ->visible(fn (UserSubscription $record): bool => $record->target() instanceof SubscriptionPack)
                            ->columnSpanFull(),
                        TextEntry::make('user')
                            ->label(__('subscription::subscription.fields.user'))
                            ->state(fn (UserSubscription $record): ?string => $record->user?->getFilamentName())
                            // Vers la fiche de qui l'a demandé (« lien vers celui qui fait la demande »).
                            ->url(fn (UserSubscription $record): ?string => self::userUrl($record->user))
                            ->color('primary')
                            ->placeholder('—'),
                        TextEntry::make('created_at')
                            ->label(__('subscription::subscription.fields.created_at'))
                            ->dateTime(),
                        TextEntry::make('amount')
                            ->label(__('subscription::subscription.fields.amount'))
                            ->state(fn (UserSubscription $record): string => $record->formattedAmount($locale)),
                        TextEntry::make('months')
                            ->label(__('subscription::subscription.fields.months'))
                            ->formatStateUsing(fn (int $state): string => trans_choice('subscription::subscription.months', $state, ['count' => $state])),
                        TextEntry::make('period')
                            ->label(__('subscription::subscription.fields.period'))
                            ->state(fn (UserSubscription $record): ?string => $record->periodLabel($locale))
                            // Ses jours de suspension rendus.
                            ->helperText(fn (UserSubscription $record): ?string => $record->extendedUntilLabel($locale))
                            ->placeholder('—'),
                    ]),
                // Son traitement par l'équipe.
                Section::make(__('subscription::subscription.fields.processed_by'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('payment_method')
                            ->label(__('subscription::subscription.fields.payment_method'))
                            ->formatStateUsing(fn (mixed $state): string => $state instanceof PaymentMethodEnum ? $state->label() : (string) (PaymentMethodEnum::tryFrom((string) $state)?->label() ?? $state))
                            ->placeholder('—'),
                        TextEntry::make('payment_reference')
                            ->label(__('subscription::subscription.fields.payment_reference'))
                            ->placeholder('—'),
                        TextEntry::make('processor')
                            ->label(__('subscription::subscription.fields.processed_by'))
                            ->state(fn (UserSubscription $record): ?string => $record->processor?->getFilamentName())
                            ->placeholder('—'),
                        TextEntry::make('processed_at')
                            ->label(__('subscription::subscription.fields.processed_at'))
                            ->dateTime()
                            ->placeholder('—'),
                        TextEntry::make('refusal_reason')
                            ->label(__('subscription::subscription.fields.refusal_reason'))
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
                // Ses messages : ceux de son pack, sur la fiche du pack (« retirer messages sur les abonnements »).
            ]);
    }

    /** « 3/5 offres », puis une ligne par offre, son titre en lien vers sa fiche quand on peut l'ouvrir ; en HTML échappé. */
    private static function packOffers(SubscriptionPack $pack, string $locale): string
    {
        return implode('<br>', [e($pack->occupiedLabel($locale)), ...self::memberLinks($pack, $locale)]);
    }

    /**
     * Ce qu'il contient : un titre par ligne, en lien vers sa fiche quand on peut l'ouvrir ; en HTML échappé.
     *
     * @return list<string>
     */
    public static function memberLinks(SubscriptionPack $pack, string $locale): array
    {
        return $pack->members()->get()->map(function (Model $offer) use ($locale): string {
            $title = e($offer->subscriptionTitle($locale));

            $url = self::editUrl($offer);

            return $url === null ? $title : '<a href="'.e($url).'" class="text-primary-600 hover:underline">'.$title.'</a>';
        })->values()->all();
    }

    /** La fiche de `$user` au back-office, quand on peut l'ouvrir. */
    public static function userUrl(?User $user): ?string
    {
        // Supprimé, sa fiche ne s'ouvre pas.
        return $user === null || $user->trashed() ? null : self::editUrl($user);
    }

    /** La page d'édition de `$record` au back-office, par sa ressource Filament, quand elle existe et qu'on peut l'ouvrir. */
    private static function editUrl(Model $record): ?string
    {
        $resource = Filament::getModelResource($record);
        if ($resource === null || ! $resource::hasPage('edit') || ! $resource::canEdit($record)) {
            return null;
        }

        return $resource::getUrl('edit', ['record' => $record]);
    }
}
