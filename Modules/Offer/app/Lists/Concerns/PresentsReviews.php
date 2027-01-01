<?php

namespace Modules\Offer\Lists\Concerns;

use Bza\Form\Support\ListItem;
use Modules\Auth\Models\User;
use Modules\Notification\Support\ActorData;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;

/**
 * Un avis signé, le même sur la page d'un membre et dans les avis d'une annonce (décision
 * 2026-12-29-avis-d-une-annonce-comme-le-profil) : la photo de l'auteur (selon sa confidentialité), sinon l'icône
 * d'utilisateur, son nom et la date ; les étoiles, le commentaire en citation. Sans cadre, un trait entre les avis.
 */
trait PresentsReviews
{
    /**
     * L'auteur et ce que `signedReview()` en lit, chargés pour toute la page.
     *
     * @return list<string>
     */
    protected function reviewAuthor(): array
    {
        return ['user.media', 'user.roles', 'user.permissions'];
    }

    protected function signedReview(OfferReview|GuestReview $review): ListItem
    {
        $author = $review->user;
        $viewer = $this->user instanceof User ? $this->user : null;
        $actor = $author instanceof User ? ActorData::forNotification($author, $viewer, initials: false) : null;

        $item = ListItem::make($review->getKey(), (string) ($actor['name'] ?? $author?->display_name ?? ''))
            ->avatar($actor['photo'] ?? null, '', inline: true)
            ->date($review->created_at?->toIso8601String())
            // En entier : l'avis n'ouvre rien, il ne se lirait nulle part ailleurs (décision 2026-12-29-avis-en-entier).
            ->quote($review->comment, 1000, full: true)
            ->rating($review->rating, 1)
            ->reviewLayout();
        // La réponse de l'annonceur, sous l'avis d'un client seulement (contrat 2026-12-29-repondre-publiquement-a-un-avis) ;
        // les listes qui la montrent la chargent avec `reply`.
        $reply = $review instanceof OfferReview ? $review->reply : null;
        $locale = $viewer?->preferredLocale() ?? app()->getLocale();

        return $reply === null ? $item : $item->reply($reply->heading($locale), (string) $reply->comment);
    }
}
