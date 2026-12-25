<?php

namespace Modules\Offer\Filament\Resources\ReviewResource\Pages;

use App\Filament\Pages\Concerns\HasNoBreadcrumbs;
use Filament\Resources\Pages\ListRecords;
use Modules\Offer\Filament\Resources\GuestReviewResource;

class ListGuestReviews extends ListRecords
{
    use HasNoBreadcrumbs;
    use HasReviewTabs;

    protected static string $resource = GuestReviewResource::class;
}
