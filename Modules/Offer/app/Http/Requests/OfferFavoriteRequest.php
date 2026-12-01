<?php

namespace Modules\Offer\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Offer\Models\Wishlist;

/**
 * Ranger une offre dans une nouvelle liste nommée `name` (« Créer une liste », décisions 2026-11-27-listes-de-favoris et
 * 2026-12-01-panneau-favoris-servi) ; sans nom, dans sa première liste. L'une de ses listes existantes :
 * `PUT /offers/{offer}/wishlists/{wishlist}`.
 */
class OfferFavoriteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:'.Wishlist::NAME_MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => (string) __('offer::offer.wishlists.name')];
    }
}
