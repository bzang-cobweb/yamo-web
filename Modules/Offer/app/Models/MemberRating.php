<?php

namespace Modules\Offer\Models;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Auth\Models\User;

/**
 * La note qu'un propriétaire donne au membre après un séjour ou une visite terminé (décision 2026-12-07-noter-le-membre) :
 * de 1 à 5 au dixième, un commentaire facultatif. Une par demande ; modifiable pendant le délai des avis, puis figée.
 * Leur moyenne est « Note comme voyageur » sur la page du membre.
 *
 * @property int $booking_id
 * @property int $author_id le propriétaire qui note
 * @property int $user_id le membre noté
 * @property float $rating
 * @property string|null $comment
 * @property-read Booking $booking
 * @property-read User $author
 * @property-read User $user
 */
#[Fillable(['booking_id', 'author_id', 'user_id', 'rating', 'comment'])]
class MemberRating extends Model
{
    public const COMMENT_MAX_LENGTH = 1000;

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
        return $this->created_at === null || ! $this->created_at->copy()->addDays(Setting::reviewEditDays())->isPast();
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
