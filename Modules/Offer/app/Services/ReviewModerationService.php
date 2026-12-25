<?php

namespace Modules\Offer\Services;

use Illuminate\Support\Facades\DB;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Services\MemberMeasureService;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;

/**
 * Retirer ou remettre un avis, au back-office, d'où que ce soit (contrat 2026-12-25-moderation-et-delai-des-avis) : il reste
 * enregistré, les notes suivent (`saved` des deux modèles), et son auteur l'apprend dans un fil « Avis retiré ».
 */
final class ReviewModerationService
{
    public function __construct(private readonly MemberMeasureService $measures) {}

    /** Déjà retiré : rien de plus, son auteur n'est pas prévenu deux fois. */
    public function remove(OfferReview|GuestReview $review, MemberReportReasonEnum $reason, ?string $note, ?User $by): void
    {
        $note = trim((string) $note);
        DB::transaction(function () use ($review, $reason, $note, $by): void {
            if ($this->reread($review)->isRemoved()) {
                return;
            }
            $this->mark($review, ['removed_at' => now(), 'removed_by' => $by?->getKey(), 'removal_reason' => $reason, 'removal_note' => $note === '' ? null : $note]);
            if (self::tellsAuthor($review, $by)) {
                $this->measures->reviewRemoved($review->user, (int) $review->booking_id, self::about($review), $reason, $by, $note);
            }
        });
    }

    /** L'avis et la note reviennent tels qu'ils étaient. */
    public function restore(OfferReview|GuestReview $review, ?User $by): void
    {
        DB::transaction(function () use ($review, $by): void {
            if (! $this->reread($review)->isRemoved()) {
                return;
            }
            $this->mark($review, ['removed_at' => null, 'removed_by' => null, 'removal_reason' => null, 'removal_note' => null]);
            $this->measures->reviewRestored((int) $review->user_id, (int) $review->booking_id, self::about($review), tell: self::tellsAuthor($review, $by));
        });
    }

    /** Pas un compte supprimé, ni la personne de l'équipe qui agit sur son propre avis. */
    private static function tellsAuthor(OfferReview|GuestReview $review, ?User $by): bool
    {
        return $review->user !== null && ! $review->user->trashed() && $by?->is($review->user) !== true;
    }

    /** Ce que l'avis évalue, dans la langue de son auteur : « Studio meublé », ou le nom d'utilisateur du client. */
    private static function about(OfferReview|GuestReview $review): string
    {
        return $review instanceof GuestReview
            ? (string) $review->booking->user?->display_name
            : '« '.$review->booking->offerTitle($review->user?->preferredLocale()).' »';
    }

    /** @param  array<string, mixed>  $values */
    private function mark(OfferReview|GuestReview $review, array $values): void
    {
        // Sa date, montrée et qui l'ordonne dans les listes, ne change pas.
        $review->timestamps = false;
        $review->forceFill($values)->save();
        $review->timestamps = true;
    }

    /** Relu sous verrou : deux personnes de l'équipe qui agissent ensemble ne préviennent pas deux fois. */
    private function reread(OfferReview|GuestReview $review): OfferReview|GuestReview
    {
        $fresh = $review->newQuery()->withRemoved()->whereKey($review->getKey())->lockForUpdate()->firstOrFail();
        $review->setRawAttributes($fresh->getAttributes(), true);

        return $review;
    }
}
