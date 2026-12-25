<?php

namespace Modules\Offer\Filament\Resources\ReviewResource\Pages;

use Filament\Navigation\NavigationItem;
use Filament\Pages\Enums\SubNavigationPosition;
use Modules\Offer\Filament\Resources\GuestReviewResource;
use Modules\Offer\Filament\Resources\OfferReviewResource;

/** « Des clients », « Des annonceurs » : les deux onglets de « Avis », en haut. */
trait HasReviewTabs
{
    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return SubNavigationPosition::Top;
    }

    /** @return list<NavigationItem> */
    public function getSubNavigation(): array
    {
        return array_map(fn (string $resource, string $label): NavigationItem => NavigationItem::make((string) __('offer::review.resource.'.$label))
            ->url($resource::getUrl())
            ->isActiveWhen(fn (): bool => static::getResource() === $resource), [OfferReviewResource::class, GuestReviewResource::class], ['clients', 'owners']);
    }
}
