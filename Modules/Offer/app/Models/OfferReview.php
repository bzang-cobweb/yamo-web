<?php

namespace Modules\Offer\Models;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Modules\Auth\Models\User;
use Modules\Offer\Database\Factories\OfferReviewFactory;

/**
 * L'avis d'un membre sur une offre (décision 2026-11-19-contrat-avis-offres) :
 * une note de 1 à 5 et un commentaire, publié aussitôt. Un seul par séjour ; l'offre se lit par le séjour (décision
 * 2026-12-08-avis-offre-par-sejour). Le commentaire n'est pas traduit.
 *
 * @property int $user_id
 * @property int $booking_id le séjour qu'il note (décision 2026-12-07-avis-par-sejour)
 * @property float $rating note au dixième, de 1,0 à 5,0 (décision 2026-11-27-note-au-dixieme)
 * @property string $comment
 * @property-read Offer $offer
 * @property-read User $user
 */
#[Fillable(['user_id', 'booking_id', 'rating', 'comment'])]
#[UseFactory(OfferReviewFactory::class)]
class OfferReview extends Model
{
    /** @use HasFactory<OfferReviewFactory> */
    use HasFactory;

    // 500 caractères au plus (décision 2026-12-18-limites-500).
    public const COMMENT_MAX_LENGTH = 500;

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
        // Figé aussi dès que le propriétaire a donné le sien : les deux avis se lisent, ni l'un ni l'autre ne change
        // (décision 2026-12-08-avis-figes-une-fois-les-deux-donnes).
        if ($this->booking?->guestReview !== null) {
            return false;
        }

        return $this->created_at === null || ! $this->created_at->copy()->addDays(Setting::reviewEditDays())->isPast();
    }

    /**
     * Les avis publiés, lus par les autres (décision 2026-12-08-avis-publie-apres-le-proprietaire) : le propriétaire a
     * donné le sien sur ce séjour, ou le délai des avis est passé depuis celui-ci. Avant, seul son auteur le lit.
     *
     * @param  Builder<self>  $query
     */
    public function scopeRevealed(Builder $query): void
    {
        $query->where(fn (Builder $revealed) => $revealed
            ->whereHas('booking', fn (Builder $stay) => $stay->whereHas('guestReview'))
            ->orWhere('offer_reviews.created_at', '<=', now()->subDays(Setting::reviewEditDays())));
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
     * Son offre, par son séjour (décision 2026-12-08-avis-offre-par-sejour).
     *
     * @return HasOneThrough<Offer, Booking, $this>
     */
    public function offer(): HasOneThrough
    {
        return $this->hasOneThrough(Offer::class, Booking::class, 'id', 'id', 'booking_id', 'offer_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        // Supprimé compris : son nom d'utilisateur reste (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Le séjour qu'il note (décision 2026-12-07-avis-par-sejour).
     *
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
