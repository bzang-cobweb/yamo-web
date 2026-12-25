<?php

namespace Modules\Offer\Filament\Resources\ReviewResource\Pages;

use Illuminate\Support\Collection;
use Modules\Auth\Filament\MemberMeasureThread;
use Modules\Auth\Models\MemberMeasure;
use Modules\Offer\Filament\Resources\ReviewResource\ReviewActions;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;

/** « Retirer » ou « Remettre », et le fil avec son auteur s'il a été retiré. */
trait HasReviewActions
{
    protected function getHeaderActions(): array
    {
        return [
            MemberMeasureThread::action(
                fn (OfferReview|GuestReview $record): Collection => MemberMeasure::query()->where('kind', MemberMeasure::REVIEW_REMOVED)
                    ->where('booking_id', $record->booking_id)->where('user_id', $record->user_id)->oldest('id')->get(),
                fn (OfferReview|GuestReview $record): string => (string) $record->user?->display_name,
                ability: 'delete',
            ),
            ReviewActions::remove(),
            ReviewActions::restore(),
        ];
    }
}
