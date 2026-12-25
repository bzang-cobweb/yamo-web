<?php

namespace Modules\Offer\Filament\Resources\ReviewResource\Pages;

use App\Filament\Pages\Concerns\HasRecordTitleBreadcrumbs;
use Filament\Resources\Pages\ViewRecord;
use Modules\Offer\Filament\Resources\OfferReviewResource;

class ViewOfferReview extends ViewRecord
{
    use HasRecordTitleBreadcrumbs;
    use HasReviewActions;

    protected static string $resource = OfferReviewResource::class;
}
