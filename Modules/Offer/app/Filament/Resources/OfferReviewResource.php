<?php

namespace Modules\Offer\Filament\Resources;

use Filament\Support\Icons\Heroicon;
use Modules\Offer\Filament\Resources\ReviewResource\Pages\ListOfferReviews;
use Modules\Offer\Filament\Resources\ReviewResource\Pages\ViewOfferReview;
use Modules\Offer\Models\OfferReview;

/** Les avis des clients sur les logements ; l'entrée « Avis » du menu, pour les deux. */
class OfferReviewResource extends AbstractReviewResource
{
    protected static ?string $model = OfferReview::class;

    protected static ?string $slug = 'reviews';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?int $navigationSort = 30;

    /** Allumée aussi sur les avis des annonceurs. */
    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        return [static::getRouteBaseName().'.*', GuestReviewResource::getRouteBaseName().'.*'];
    }

    public static function getPages(): array
    {
        return ['index' => ListOfferReviews::route('/'), 'view' => ViewOfferReview::route('/{record}')];
    }
}
