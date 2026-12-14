<?php

namespace Modules\Offer\Lists;

use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * « Mes packs » (décision 2026-12-14-mes-packs) : les packs d'offres du compte, en cours d'abord ; une carte par pack
 * (« Pack de 10 offres », « 4 sur 10 offres », « Jusqu'au 13 janv. 2027 », « En cours » ou « Terminé ») qui ouvre ses
 * offres (`OfferPackListing`).
 */
class MyPackListing extends Listing
{
    public static function name(): string
    {
        return 'subscription.packs.mine';
    }

    /** Le compte a-t-il un pack ? Sinon, pas de lien dans « Espace annonceur ». */
    public static function hasPacks(User $user): bool
    {
        return SubscriptionPack::query()->where('type', 'offer')->where('user_id', $user->getKey())->exists();
    }

    /** « 2 packs en cours », « Aucun pack en cours ». */
    public static function runningLine(User $user): string
    {
        $running = SubscriptionPack::query()->where('type', 'offer')->where('user_id', $user->getKey())->whereDate('expires_at', '>=', today())->count();

        return trans_choice('subscription::subscription.pack.count_running', $running, ['count' => $running]);
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function title(): string
    {
        return (string) __('subscription::subscription.pack.mine');
    }

    public function searchPlaceholder(): ?string
    {
        return null;
    }

    public function emptyText(): ?string
    {
        return (string) __('subscription::subscription.pack.empty');
    }

    /** @return Builder<SubscriptionPack> */
    public function query(): Builder
    {
        return SubscriptionPack::query()
            ->where('type', 'offer')
            ->where('user_id', (int) ($this->user?->getAuthIdentifier() ?? 0))
            ->withCount('members')
            // En cours d'abord, la fin la plus proche en tête ; puis les finis, le plus récent d'abord.
            ->orderByRaw('case when expires_at >= ? then 0 else 1 end', [today()->toDateString()])
            ->orderByRaw('case when expires_at >= ? then expires_at end asc', [today()->toDateString()])
            ->orderByDesc('expires_at')
            ->orderByDesc('id');
    }

    public function item(Model $record): ListItem
    {
        /** @var SubscriptionPack $record */
        $locale = app()->getLocale();
        $running = $record->isRunning();

        return ListItem::make($record->getKey(), $record->titleLabel($locale), $record->occupiedLabel($locale, (int) $record->members_count))
            ->detail($record->periodLabel($locale))
            ->tag((string) __('subscription::subscription.pack.'.($running ? 'running' : 'ended')), $running ? 'success' : 'neutral')
            ->tagRight()
            // Ouvre ses offres, en cartes comme les favoris (décision 2026-12-14-mes-packs).
            ->tap((string) __('subscription::subscription.pack.open'), list: OfferPackListing::name(), filter: [OfferPackListing::PACK => (string) $record->getKey()]);
    }
}
