<?php

namespace Modules\Offer\Services;

use Illuminate\Database\Eloquent\Builder;
use Modules\Auth\Contracts\EmptiesAccount;
use Modules\Auth\Models\User;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferFavorite;
use Modules\Offer\Models\Wishlist;

/**
 * Les annonces d'un compte qu'on vide gardent titre, catégorie, prix et adresse, pour que les réservations restent lisibles ;
 * description, instructions d'arrivée, téléphone, e-mail et photos partent. Ses favoris et ses listes aussi ; ses
 * réservations et ses avis restent.
 */
final class OfferAccountEmptier implements EmptiesAccount
{
    public function emptyAccount(User $user): void
    {
        self::offers($user)->eachById(function (Offer $offer): void {
            $details = $offer->details;
            if (is_array($details)) {
                unset($details['arrival_instructions']);
            }
            $offer->forceFill(['description' => null, 'phone' => null, 'email' => null, 'details' => $details])->saveQuietly();
        });
        OfferFavorite::query()->where('user_id', $user->getKey())->delete();
        Wishlist::query()->where('user_id', $user->getKey())->delete();
    }

    public function deleteFiles(User $user): void
    {
        self::offers($user)->eachById(fn (Offer $offer) => $offer->media()->get()->each->delete());
    }

    /** Toutes, retirées et d'un autre pays comprises. @return Builder<Offer> */
    private static function offers(User $user): Builder
    {
        return Offer::query()->withoutGlobalScopes()->where('user_id', $user->getKey());
    }
}
