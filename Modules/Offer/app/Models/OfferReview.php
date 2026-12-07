<?php

namespace Modules\Offer\Models;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Auth\Models\User;
use Modules\Offer\Database\Factories\OfferReviewFactory;

/**
 * L'avis d'un membre sur une offre (décision 2026-11-19-contrat-avis-offres) :
 * une note de 1 à 5 et un commentaire, publié aussitôt. Un seul par membre et par
 * offre. Le commentaire n'est pas traduit.
 *
 * @property int $offer_id
 * @property int $user_id
 * @property int|null $booking_id le séjour qu'il note (décision 2026-12-07-avis-par-sejour) ; vide pour un avis d'avant
 * @property float $rating note au dixième, de 1,0 à 5,0 (décision 2026-11-27-note-au-dixieme)
 * @property string $comment
 * @property-read Offer $offer
 * @property-read User $user
 */
#[Fillable(['offer_id', 'user_id', 'booking_id', 'rating', 'comment'])]
#[UseFactory(OfferReviewFactory::class)]
class OfferReview extends Model
{
    /** @use HasFactory<OfferReviewFactory> */
    use HasFactory;

    public const COMMENT_MAX_LENGTH = 1000;

    /**
     * @return array<string, string>
     */
    /** Chaque avis donné, changé ou retiré met à jour la note de son offre (décision 2026-11-25-accueil-a-grande-echelle). */
    /**
     * Modifiable pendant le délai réglé dans le back-office, compté depuis sa publication ; ensuite figé (décision
     * 2026-12-02-avis-modifiable-14-jours).
     */
    public function isEditable(): bool
    {
        return $this->created_at === null || ! $this->created_at->copy()->addDays(Setting::reviewEditDays())->isPast();
    }

    protected static function booted(): void
    {
        static::saved(fn (self $review) => $review->offer?->refreshReviewSummary());
        static::deleted(fn (self $review) => $review->offer?->refreshReviewSummary());
    }

    protected function casts(): array
    {
        return ['rating' => 'float'];
    }

    /**
     * @return BelongsTo<Offer, $this>
     */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Le séjour qu'il note (décision 2026-12-07-avis-par-sejour) ; `null` pour un avis d'avant.
     *
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
