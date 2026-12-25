<?php

namespace Modules\Offer\Filament\Resources;

use Modules\Offer\Filament\Resources\ReviewResource\Pages\ListGuestReviews;
use Modules\Offer\Filament\Resources\ReviewResource\Pages\ViewGuestReview;
use Modules\Offer\Models\GuestReview;

/** Les avis des annonceurs sur les clients : le second onglet de « Avis », sans entrée de menu à elle. */
class GuestReviewResource extends AbstractReviewResource
{
    protected static ?string $model = GuestReview::class;

    protected static ?string $slug = 'guest-reviews';

    protected static bool $shouldRegisterNavigation = false;

    public static function getPages(): array
    {
        return ['index' => ListGuestReviews::route('/'), 'view' => ViewGuestReview::route('/{record}')];
    }
}
