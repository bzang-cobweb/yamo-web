<?php

namespace Modules\Offer\Lists;

use Illuminate\Database\Eloquent\Builder;
use Modules\Auth\Models\User;
use Modules\Offer\Lists\Concerns\TabsMyReviews;
use Modules\Offer\Support\ReviewsToGive;

/**
 * « Mes avis » › « À donner » (contrat 2026-12-10-mes-avis) : ses séjours terminés où son avis est dû, calculés
 * (`ReviewsToGive`), en cartes de réservation comme « Mes réservations », chacune ouverte sur sa page.
 */
class MyReviewsToGiveListing extends BookingListing
{
    use TabsMyReviews;

    public static function name(): string
    {
        return 'offer.reviews.to_give';
    }

    /** Ni statut, ni période, ni lieu : la liste est courte. */
    public function filters(): array
    {
        return [];
    }

    public function filtersFor(array $filters): array
    {
        return [];
    }

    protected function applyFilters(Builder $query, array $filters): void {}

    public function query(): Builder
    {
        return parent::query()->whereKey($this->user instanceof User ? app(ReviewsToGive::class)->asMember($this->user) : []);
    }

    /** « 2 avis à donner ». */
    public function headingFor(array $filters, ?string $search = null): array
    {
        $count = $this->countFor($search, $filters);

        return ['title' => $count === 0 ? null : trans_choice('offer::guest_review.to_review', $count, ['count' => $count]), 'subtitle' => null];
    }

    public function emptyText(): string
    {
        return __('offer::review.mine.to_give_empty');
    }
}
