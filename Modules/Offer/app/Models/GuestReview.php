<?php

namespace Modules\Offer\Models;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Auth\Models\User;

/**
 * La note qu'un propriétaire donne au membre après un séjour ou une visite terminé (décision 2026-12-07-noter-le-membre) :
 * de 1 à 5 au dixième, un commentaire facultatif. Une par demande ; modifiable pendant le délai des avis, puis figée.
 * Leur moyenne est « Note comme client » sur la page du membre.
 *
 * @property int $booking_id le séjour ; le membre noté est son voyageur (décision 2026-12-08-avis-offre-par-sejour)
 * @property int $user_id l'auteur, le propriétaire qui note
 * @property float $rating
 * @property string|null $comment
 * @property-read Booking $booking
 * @property-read User $user l'auteur
 */
#[Fillable(['booking_id', 'user_id', 'rating', 'comment'])]
class GuestReview extends Model
{
    // 500 caractères au plus (décision 2026-12-18-limites-500).
    public const COMMENT_MAX_LENGTH = 500;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['rating' => 'float'];
    }

    /** Modifiable pendant le délai des avis réglé dans le back-office (décision 2026-12-02-avis-modifiable-14-jours). */
    public function isEditable(): bool
    {
        // Figée aussi dès que le membre a donné son avis (décision 2026-12-08-avis-figes-une-fois-les-deux-donnes).
        if ($this->booking?->offerReview !== null) {
            return false;
        }

        return $this->created_at === null || ! $this->created_at->copy()->addDays(Setting::reviewEditDays())->isPast();
    }

    /**
     * Lisible par les autres que son auteur (à l'aveugle, décision 2026-12-12-noter-le-client-en-premier) : quand le membre a
     * donné son avis sur ce séjour, ou quand le délai des avis est passé depuis qu'elle a été donnée, comme
     * `OfferReview::scopeRevealed`.
     *
     * @param  Builder<self>  $query
     */
    public function scopeRevealed(Builder $query): void
    {
        $query->where(fn (Builder $revealed) => $revealed
            ->whereHas('booking', fn (Builder $stay) => $stay->whereHas('offerReview'))
            ->orWhere('guest_reviews.created_at', '<=', now()->subDays(Setting::reviewEditDays())));
    }

    /** Donnée, elle publie l'avis du membre sur ce séjour : la note de l'offre se recalcule (décision 2026-12-08-avis-publie-apres-le-proprietaire). */
    protected static function booted(): void
    {
        static::saved(fn (self $review) => $review->booking?->offer?->refreshReviewSummary());
        static::deleted(fn (self $review) => $review->booking?->offer?->refreshReviewSummary());
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * L'auteur, le propriétaire qui note, comme pour un avis sur une offre.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        // Supprimé compris : son nom d'utilisateur reste (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        return $this->belongsTo(User::class)->withTrashed();
    }
}
