<?php

namespace Modules\Offer\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Offer\Database\Factories\OfferReviewFactory;
use Modules\Offer\Models\Concerns\HasReports;
use Modules\Offer\Models\Concerns\IsModeratedReview;

/**
 * L'avis d'un membre sur une offre (décision 2026-11-19-contrat-avis-offres) :
 * une note de 1 à 5 et un commentaire. Un seul par séjour ; l'offre se lit par le séjour (décision
 * 2026-12-08-avis-offre-par-sejour). Le commentaire n'est pas traduit.
 *
 * @property int $user_id
 * @property int $booking_id le séjour qu'il note (décision 2026-12-07-avis-par-sejour)
 * @property float $rating note au dixième, de 1,0 à 5,0 (décision 2026-11-27-note-au-dixieme)
 * @property string $comment
 * @property-read Offer $offer
 * @property-read User $user
 * @property-read OfferReviewReply|null $reply
 * @property-read OfferReviewReply|null $givenReply
 */
#[Fillable(['user_id', 'booking_id', 'rating', 'comment'])]
#[UseFactory(OfferReviewFactory::class)]
class OfferReview extends Model
{
    /** @use HasFactory<OfferReviewFactory> */
    use HasFactory;

    use HasReports;
    use IsModeratedReview;

    // 500 caractères au plus (décision 2026-12-18-limites-500).
    public const COMMENT_MAX_LENGTH = 500;

    public static function reportType(): string
    {
        return MemberReport::OFFER_REVIEW;
    }

    protected static function otherGivenRelation(): string
    {
        return 'givenGuestReview';
    }

    /** Chaque avis donné, changé ou retiré met à jour la note de son offre (décision 2026-11-25-accueil-a-grande-echelle). */
    protected static function booted(): void
    {
        static::saved(fn (self $review) => $review->offer?->refreshReviewSummary());
        static::deleted(fn (self $review) => $review->offer?->refreshReviewSummary());
    }

    /**
     * @return array<string, string>
     */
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

    /**
     * La réponse publique de l'annonceur (contrat 2026-12-29-repondre-publiquement-a-un-avis).
     *
     * @return HasOne<OfferReviewReply, $this>
     */
    public function reply(): HasOne
    {
        return $this->hasOne(OfferReviewReply::class);
    }

    /**
     * La même, même retirée par l'équipe.
     *
     * @return HasOne<OfferReviewReply, $this>
     */
    public function givenReply(): HasOne
    {
        return $this->hasOne(OfferReviewReply::class)->withRemoved();
    }
}
