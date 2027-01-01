<?php

namespace Modules\Offer\Support;

use Bza\Form\Support\DisplayTime;
use Modules\Auth\Models\User;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;

/** Ce qu'un avis montre de la même façon partout : sa réponse publique, et le séjour, pour ses deux parties. */
final class ReviewCard
{
    /**
     * Le séjour de l'avis, pour ses deux parties seulement : un autre membre, qui lit l'avis sur l'annonce, n'apprend pas quand
     * son auteur y était (décision 2027-01-01-avis-ancien-affichage-en-panneau).
     */
    public static function stay(OfferReview|GuestReview $review, ?User $reader): ?string
    {
        return self::isParty($review, $reader) ? ReviewPanel::lines($review->booking) : null;
    }

    /**
     * La date d'un avis, la même sur sa carte, dans la liste et dans son panneau : « il y a 5 min », « hier à 10:30 », puis
     * « 17 déc. 2026 17:01 » (décision 2027-01-01-avis-meme-date-dans-le-panneau).
     */
    public static function date(OfferReview|GuestReview|null $review, ?string $locale = null): ?string
    {
        return DisplayTime::relative($review?->created_at, $locale);
    }

    /** Ce lecteur est-il le client ou l'annonceur du séjour de cet avis ? */
    public static function isParty(OfferReview|GuestReview $review, ?User $reader): bool
    {
        $booking = $review->booking;

        return $booking !== null && $reader !== null
            && in_array((int) $reader->getKey(), [(int) $booking->user_id, (int) $booking->host_id], true);
    }

    /**
     * La réponse publique, sous l'avis : le nom de l'annonceur, la date dessous comme celle d'un avis, puis le texte (décision
     * 2027-01-01-reponse-signee-du-nom).
     *
     * @return array{title: string, text: string, date: string|null}
     */
    public static function reply(OfferReviewReply $reply, ?string $locale = null): array
    {
        return [
            'title' => (string) $reply->user?->display_name,
            'text' => (string) $reply->comment,
            'date' => DisplayTime::relative($reply->created_at, $locale),
        ];
    }
}
