<?php

namespace Modules\Offer\Lists\Concerns;

use Bza\Form\Support\ListItem;
use Closure;
use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Auth\Models\User;
use Modules\Notification\Support\ActorData;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;
use Modules\Offer\Services\MemberProfile;
use Modules\Offer\Support\ReviewCard;
use Modules\Offer\Support\ReviewReport;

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
     * @return array<array-key, mixed>
     */
    protected function reviewAuthor(): array
    {
        return ['user.media', 'user.roles', 'user.permissions', 'reports' => $this->myReports(...)];
    }

    /**
     * La réponse de l'annonceur, sous les avis des clients.
     *
     * @return array<string, Closure>
     */
    protected function reviewReply(): array
    {
        return ['reply' => fn (Relation $reply) => $reply->with(['user', 'reports' => $this->myReports(...)])];
    }

    /** Seulement les signalements de ce compte : « Voir mon signalement ». */
    private function myReports(Relation $reports): void
    {
        $reports->where('reporter_id', $this->user?->getAuthIdentifier());
    }

    /**
     * En tête de la liste, la note et le nombre d'avis, « 4,8 (2) », en titre : le même style partout (décision
     * 2027-01-01-note-des-avis-meme-style).
     *
     * @return array{title: string|null, subtitle: null, title_style: string}
     */
    protected function ratingHeading(mixed $average, int $count, string $locale): array
    {
        return [
            'title' => $average === null || $count === 0 ? null : MemberProfile::rating((float) $average, $count, $locale),
            'subtitle' => null,
            'title_style' => 'title',
        ];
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

        $item->quoteAction(...$this->report($review));

        return $reply === null ? $item : $item->reply(...ReviewCard::reply($reply, $locale))->replyAction(...$this->report($reply));
    }

    /**
     * Un drapeau à droite de l'avis, un autre à droite de la réponse (décision 2027-01-01-drapeau-par-texte) : vide, le
     * signaler ; plein, « Voir mon signalement » ; rien sur le sien, ni pour un visiteur.
     *
     * @return array<string, mixed>
     */
    private function report(OfferReview|GuestReview|OfferReviewReply $text): array
    {
        if (! $this->user instanceof User || (int) $text->user_id === (int) $this->user->getKey()) {
            return [];
        }

        return ReviewReport::icon($text, $text->reports->sortByDesc('id')->first());
    }
}
