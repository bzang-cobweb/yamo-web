<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\User;
use Modules\Notification\Support\ActorData;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;
use Modules\Offer\Services\MemberProfile;
use Modules\Offer\Support\ReviewCard;
use Modules\Offer\Support\ReviewPanel;
use Modules\Offer\Support\ReviewReport;

/**
 * « Voir l'avis », depuis le fil de son signalement (décision 2027-01-01-fil-signalement-voir-l-avis) : `?record={sorte}.{id}`,
 * à lire seulement, à la hauteur de son contenu ; une réponse signalée se lit sous son avis. Ce que son lecteur ne peut plus
 * lire (retiré, supprimé, caché) : 404.
 */
final class ReviewReadForm extends Form
{
    private OfferReview|GuestReview|null $review = null;

    /** Ouvert pour une réponse signalée, lue sous son avis ? */
    private bool $forReply = false;

    public static function name(): string
    {
        return 'offer.review.read';
    }

    /** Le lien du panneau ; `null` si ce compte ne peut pas lire ce texte. */
    public static function link(User $reader, OfferReview|GuestReview|OfferReviewReply|null $review): ?string
    {
        return $review === null || ! $reader->can('report', $review) ? null : AppScreen::form(self::name(), ReviewReport::record($review));
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function forRecord(string $key): static
    {
        [$type, $id] = array_pad(explode('.', $key, 2), 2, '');
        $review = ReviewReport::find($type, $id) ?? abort(404);
        // Les mêmes droits que pour le signaler : un texte public, d'un autre, qu'il lit.
        abort_unless($this->user instanceof User && $this->user->can('report', $review), 404);
        $this->forReply = $review instanceof OfferReviewReply;
        $this->review = $review instanceof OfferReviewReply ? $review->review : $review;

        return $this;
    }

    public function fields(): array
    {
        return [];
    }

    public function navigationTitle(): string
    {
        return (string) __('offer::report.review.read_title');
    }

    /**
     * Le titre de l'annonce, sous « Avis » ; pour l'avis reçu par un client, à ses deux parties seulement : sa page ne dit pas où
     * il a séjourné (décision 2027-01-01-avis-sur-un-client-sans-l-annonce).
     */
    public function navigationSubtitle(): ?string
    {
        if ($this->review instanceof GuestReview && ! ReviewCard::isParty($this->review, $this->user instanceof User ? $this->user : null)) {
            return null;
        }

        return ReviewPanel::navigationSubtitle($this->review?->booking);
    }

    public function title(): string
    {
        return '';
    }

    public function titleAlign(): string
    {
        return 'start';
    }

    /**
     * Son auteur en tête, avec sa ligne (note, identifié, membre depuis) comme dans l'avis ouvert, ou la photo du logement pour
     * l'avis de l'annonceur lu par son client (décision 2027-01-01-avis-de-l-annonceur-photo-du-logement) ; pour un autre membre que les
     * deux du séjour, sa ligne seulement s'il peut voir son profil. Pour une réponse signalée, personne : ce n'est pas lui que
     * l'on signale.
     */
    public function avatar(): ?array
    {
        $author = $this->review?->user;
        if ($author === null || $this->forReply) {
            return null;
        }
        $reader = $this->user instanceof User ? $this->user : null;
        if (ReviewCard::isParty($this->review, $reader)) {
            // Le client qui lit l'avis de l'annonceur : la photo du logement, comme dans « Avis de l'annonceur ».
            return $this->review instanceof GuestReview
                ? ReviewPanel::avatar($this->review->booking)
                : ReviewPanel::personAvatar($this->review->booking, $author);
        }
        $actor = ActorData::forNotification($author, $reader, initials: false);

        return [
            'name' => (string) $actor['name'],
            'initials' => '',
            'photo' => $actor['photo'] ?? null,
            'online' => false,
            'subtitle' => $this->showsProfile($author, $reader) ? app(MemberProfile::class)->summary($author, app()->getLocale(), $this->review->booking) : null,
        ];
    }

    /** Sa page s'ouvre-t-elle, en entier, pour ce lecteur ? */
    private function showsProfile(User $author, ?User $reader): bool
    {
        if ($reader === null || ! $author->hasPage() || ActorData::isBackOffice($author)) {
            return false;
        }
        // Un blocage, dans un sens ou dans l'autre : sa page n'en dit pas autant.
        if (MemberBlock::between((int) $reader->getKey(), (int) $author->getKey())) {
            return false;
        }

        return Gate::forUser($reader)->allows('viewMember', $author);
    }

    /** Le séjour, pour ses deux parties. */
    public function subtitle(): ?string
    {
        return $this->review === null ? null : ReviewCard::stay($this->review, $this->user instanceof User ? $this->user : null);
    }

    public function review(): ?array
    {
        if ($this->review === null) {
            return null;
        }
        $text = trim((string) $this->review->comment);
        $reply = $this->review instanceof OfferReview ? $this->review->reply : null;

        return [
            'rating' => round((float) $this->review->rating, 1),
            'date' => ReviewCard::date($this->review),
            'text' => $text === '' ? null : $text,
            'reply' => $reply === null ? null : ReviewCard::reply($reply),
        ];
    }

    public function hidesSubmit(): bool
    {
        return true;
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return '';
    }

    /** À lire seulement : rien à envoyer, le bouton est caché. */
    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.auth.me', SuccessAction::BACK, '');
    }
}
