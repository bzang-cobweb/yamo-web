<?php

namespace Modules\Offer\Database\Factories;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Auth\Models\User;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;

/**
 * Un avis et son séjour terminé, du même membre (décision 2026-12-08-avis-offre-par-sejour) ; `forOffer()` choisit le
 * logement.
 *
 * @extends Factory<OfferReview>
 */
class OfferReviewFactory extends Factory
{
    protected $model = OfferReview::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'booking_id' => fn (array $attributes) => $this->stay(Offer::factory(), $attributes['user_id']),
            'rating' => fake()->randomFloat(1, 1, 5),
            'comment' => fake()->sentence(),
            // Publié : donné il y a plus que le délai des avis (décision 2026-12-08-avis-publie-apres-le-proprietaire) ;
            // `fresh()` pour un avis tout juste donné.
            'created_at' => now()->subDays(Setting::reviewEditDays() + 1),
        ];
    }

    /** Tout juste donné : pas encore publié, encore modifiable. */
    public function fresh(): static
    {
        return $this->state(fn (): array => ['created_at' => now()]);
    }

    /** Sur ce logement. */
    public function forOffer(Offer $offer): static
    {
        return $this->state(fn (): array => ['booking_id' => fn (array $attributes) => $this->stay($offer, $attributes['user_id'])]);
    }

    /** Un séjour terminé de trois nuits, il y a dix jours. */
    private function stay(Offer|Factory $offer, int|string $userId): int
    {
        return (int) Booking::factory()->status(BookingStatusEnum::COMPLETED)->create([
            'offer_id' => $offer instanceof Offer ? $offer->getKey() : $offer,
            'user_id' => $userId,
            'check_in' => today()->subDays(10),
            'check_out' => today()->subDays(7),
        ])->getKey();
    }
}
