<?php

namespace Modules\Offer\Lists;

use Bza\Form\Support\Field;
use Illuminate\Database\Eloquent\Builder;
use Modules\Offer\Lists\Concerns\TabsMyReviews;
use Modules\Offer\Models\Booking;

/**
 * « Mes avis » › « À donner » (contrat 2026-12-10-mes-avis) : ses séjours terminés où son avis est dû, comme membre et
 * comme propriétaire (décision 2026-12-10-mes-avis-proprietaire), calculés
 * (`ReviewsToGive`), en cartes de réservation comme « Mes réservations », chacune ouverte sur sa page.
 */
class MyReviewsToGiveListing extends BookingListing
{
    use TabsMyReviews;

    public static function name(): string
    {
        return 'offer.reviews.to_give';
    }

    /** Ni statut, ni période, ni lieu : seulement le rôle, caché (`TabsMyReviews`). */
    public function filters(): array
    {
        return [Field::hidden(self::ROLE)];
    }

    public function filtersFor(array $filters): array
    {
        return $this->filters();
    }

    /** Le filtre caché `role` ne filtre pas lui-même : `constrain` s'en charge, même absent (client par défaut). */
    protected function applyFilters(Builder $query, array $filters): void {}

    protected function constrain(Builder $query, array $filters): void
    {
        $query->whereKey($this->toGive($filters));
    }

    /** Comme membre et comme propriétaire (décision 2026-12-10-mes-avis-proprietaire) : sans la limite à ses demandes. */
    public function query(): Builder
    {
        return Booking::query()
            ->with(['offer' => fn ($offer) => $offer->with(['media', 'address', 'country'])->withReviewSummary()->withFavoriteOf($this->user?->getAuthIdentifier())])
            ->addSelect(['bookings.*'])
            ->tap(fn (Builder $query) => Booking::withConversationOf($query, $this->user?->getAuthIdentifier()))
            ->orderByDesc('check_out')
            ->orderByDesc('id');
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
