<?php

namespace Modules\Offer\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Offer\Http\Requests\OfferFavoriteRequest;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\WishlistService;

/**
 * Le cœur d'une offre (décisions 2026-11-19-contrat-vedette-favoris et 2026-11-27-listes-de-favoris) : une offre publiée
 * du pays courant (sinon 404), pas la sienne (403).
 * - PUT `favorite` : la range dans une nouvelle liste nommée (`name`), sans nom dans sa première liste ;
 * - PUT `wishlists/{wishlist}` : la range dans l'une de ses listes nommées (le panneau du cœur, la liste servie
 *   `offer.wishlist-picker`, décision 2026-12-01-panneau-favoris-servi) ;
 * - DELETE : la retire de toutes ses listes nommées (le cœur plein).
 * Ranger ou retirer deux fois ne change rien.
 */
class OfferFavoriteController
{
    /**
     * Ranger l'offre dans une nouvelle liste nommée ; sans nom, dans sa première liste.
     */
    public function save(OfferFavoriteRequest $request, Offer $offer, WishlistService $wishlistService): Response
    {
        $wishlistService->add($request->user(), $offer, name: $request->validated('name'));

        return response()->noContent();
    }

    /**
     * Ranger l'offre dans l'une de ses listes nommées ; une autre liste (la sienne « Récemment consultés », celle d'un
     * autre) : 404.
     */
    public function saveTo(Request $request, Offer $offer, int $wishlist, WishlistService $wishlistService): Response
    {
        $wishlistService->add($request->user(), $offer, $wishlist);

        return response()->noContent();
    }

    /**
     * Retirer l'offre de toutes ses listes nommées.
     */
    public function destroy(Request $request, Offer $offer, WishlistService $wishlistService): Response
    {
        $wishlistService->removeEverywhere($request->user(), $offer);

        return response()->noContent();
    }
}
