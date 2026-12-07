<?php

namespace Modules\Offer\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Modules\Auth\Models\User;
use Modules\Auth\Support\PrivacySettings;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\OfferMessageReceived;

/**
 * Qui voit la page publique d'un membre (décision 2026-12-07-visibilite-du-profil) :
 * - lui-même, toujours ;
 * - quiconque il a contacté, quel que soit son réglage : celui qui fait le premier pas se montre. Il a demandé une
 *   offre du visiteur, ou lui a écrit ;
 * - quiconque l'a contacté, une fois qu'il a répondu : il a accepté sa demande, ou lui a répondu par message. Un refus
 *   ou un silence n'ouvre rien ;
 * - les autres, selon sa « Visibilité du profil » : tout le monde, les membres identifiés, ou personne d'autre.
 */
final class MemberVisibility
{
    /** Les étapes d'une demande où le propriétaire l'a acceptée. */
    private const ACCEPTED = [BookingStatusEnum::ACCEPTED, BookingStatusEnum::COMPLETED];

    public static function allows(User $viewer, User $member): bool
    {
        if ($viewer->is($member)) {
            return true;
        }

        $setting = $member->privacySettings()[PrivacySettings::VISIBILITY];
        if ($setting === PrivacySettings::ANYONE) {
            return true;
        }

        if ($setting === PrivacySettings::IDENTIFIED && $viewer->isIdentified()) {
            return true;
        }

        return self::reachedOut($member, $viewer);
    }

    /**
     * `$member` s'est tourné vers `$viewer` : il a demandé une de ses offres, accepté une de ses demandes, ou lui a
     * écrit (un premier message ou une réponse).
     */
    public static function reachedOut(User $member, User $viewer): bool
    {
        $requested = Booking::query()
            ->where('user_id', $member->getKey())
            ->whereHas('offer', fn (Builder $offer) => $offer->where('user_id', $viewer->getKey()))
            ->exists();
        if ($requested) {
            return true;
        }

        $accepted = Booking::query()
            ->where('user_id', $viewer->getKey())
            ->whereIn('status', self::ACCEPTED)
            ->whereHas('offer', fn (Builder $offer) => $offer->where('user_id', $member->getKey()))
            ->exists();
        if ($accepted) {
            return true;
        }

        return self::wrote($member, $viewer);
    }

    /** Un message de `$member` à `$viewer`, dans un fil sur une offre de l'un d'eux. */
    private static function wrote(User $member, User $viewer): bool
    {
        // Les fils de messages : `<préfixe><offre>:<membre>` (décision 2026-11-26-messages-editeur).
        $threads = fn (User $writer, User $publisher): array => Offer::query()->where('user_id', $publisher->getKey())->pluck('id')
            ->map(fn (mixed $offerId): string => OfferMessageReceived::thread((int) $offerId, (int) $writer->getKey()))
            ->all();
        $all = [...$threads($member, $viewer), ...$threads($viewer, $member)];
        if ($all === []) {
            return false;
        }

        return DatabaseNotification::query()
            ->whereIn('thread', $all)
            ->where('user_id', $member->getKey())
            ->where('notifiable_type', $viewer->getMorphClass())
            ->where('notifiable_id', $viewer->getKey())
            ->exists();
    }
}
