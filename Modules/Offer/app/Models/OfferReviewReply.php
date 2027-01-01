<?php

namespace Modules\Offer\Models;

use Bza\Form\Support\DisplayTime;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Auth\Models\User;
use Modules\Offer\Models\Concerns\HasTeamRemoval;

/**
 * La réponse publique de l'annonceur sous l'avis d'un client (contrat 2026-12-29-repondre-publiquement-a-un-avis) : une par
 * avis. Elle se lit par son avis, donc jamais quand il est retiré ou pas encore public. Supprimée par son auteur, sa ligne
 * reste, sans texte : publiée de nouveau, le client n'est pas prévenu une deuxième fois.
 *
 * @property int $offer_review_id
 * @property int $user_id l'annonceur
 * @property string|null $comment
 * @property-read OfferReview|null $review
 * @property-read User|null $user
 */
#[Fillable(['offer_review_id', 'user_id', 'comment'])]
class OfferReviewReply extends Model
{
    use HasTeamRemoval;
    use SoftDeletes;

    /** Comme un avis. */
    public const COMMENT_MAX_LENGTH = OfferReview::COMMENT_MAX_LENGTH;

    /** @return BelongsTo<OfferReview, $this> l'avis, même retiré par l'équipe */
    public function review(): BelongsTo
    {
        return $this->belongsTo(OfferReview::class, 'offer_review_id')->withRemoved();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** « Réponse de l'annonceur · 3 janv. 2027 », au-dessus de son texte. */
    public function heading(string $locale): string
    {
        return __('offer::review.reply.heading', [], $locale).' · '.DisplayTime::date($this->created_at, 'll', $locale);
    }
}
