<?php

namespace Modules\Offer\Services;

use Illuminate\Support\Facades\DB;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\User;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;
use Modules\Offer\Notifications\ReviewReplied;

/**
 * La réponse de l'annonceur à l'avis d'un client sur ce séjour : la publier, la modifier, la supprimer (contrat
 * 2026-12-29-repondre-publiquement-a-un-avis). Ses droits sont dans `BookingPolicy::replyToReview`.
 */
final class ReviewReplyService
{
    public function publish(Booking $stay, string $text): void
    {
        DB::transaction(function () use ($stay, $text): void {
            // L'avis et sa réponse sous verrou : deux envois en même temps ne font qu'une réponse, et un seul message ; l'équipe
            // ne retire pas un texte pendant qu'il change.
            $review = OfferReview::query()->where('booking_id', $stay->getKey())->lockForUpdate()->firstOrFail();
            $reply = OfferReviewReply::query()->withTrashed()->withRemoved()->lockForUpdate()->firstOrNew(['offer_review_id' => $review->getKey()]);
            abort_if($reply->isRemoved(), 403, __('offer::review.reply.removed'));

            // Supprimée puis publiée de nouveau : sa date est celle de maintenant.
            if ($reply->trashed()) {
                $reply->forceFill(['deleted_at' => null, 'created_at' => now()]);
            }
            $reply->fill(['user_id' => $stay->host_id, 'comment' => trim($text)])->save();

            if ($reply->wasRecentlyCreated && self::tells($stay)) {
                $stay->user->notify(new ReviewReplied($reply));
            }
        });
    }

    /** Sans réponse, rien à faire. */
    public function delete(Booking $stay): void
    {
        DB::transaction(function () use ($stay): void {
            // Le même ordre de verrous que `publish()`.
            $review = OfferReview::query()->where('booking_id', $stay->getKey())->lockForUpdate()->first();
            $reply = $review?->reply()->lockForUpdate()->first();
            // Son texte est effacé, pas seulement caché.
            $reply?->forceFill(['comment' => null])->save();
            $reply?->delete();
        });
    }

    /** Pas un compte supprimé ou suspendu, ni quand l'un des deux a bloqué l'autre. */
    private static function tells(Booking $stay): bool
    {
        $guest = $stay->user;
        if (! $guest instanceof User || $guest->trashed() || $guest->isSuspended()) {
            return false;
        }

        return ! MemberBlock::between((int) $stay->user_id, (int) $stay->host_id);
    }
}
