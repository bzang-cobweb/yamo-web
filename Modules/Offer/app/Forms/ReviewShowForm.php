<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\DisplayTime;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\FormAction;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;
use Modules\Offer\Support\BookingSpaceMenu;
use Modules\Offer\Support\ReviewPanel;

/**
 * Un avis lu en entier, dans un panneau à la hauteur de son contenu, depuis une carte de « Vos avis » ou « Avis sur vous »
 * (décision 2026-12-10-avis-panneau, comme Booking.com) : l'offre dans la barre ; l'auteur (ou « Votre avis ») et le
 * séjour ; la note, la date et le texte, en lecture seule. `?record=<demande>.given|received` ; un avis encore caché
 * (à l'aveugle) ou sans lien avec le compte : 404.
 */
class ReviewShowForm extends Form
{
    public const GIVEN = 'given';

    public const RECEIVED = 'received';

    private ?Booking $booking = null;

    private OfferReview|GuestReview|null $review = null;

    private ?User $author = null;

    public static function name(): string
    {
        return 'offer.review.show';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    /** Le lien du panneau de l'avis `$view` (`given`, `received`) de la demande `$booking`. */
    public static function link(Booking $booking, string $view): string
    {
        return AppScreen::form(self::name(), $booking->getKey().'.'.$view);
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function forRecord(string $key): static
    {
        [$bookingKey, $view] = array_pad(explode('.', $key, 2), 2, null);
        $booking = ctype_digit((string) $bookingKey) ? Booking::query()->with(['offer', 'host', 'user', 'offerReview.givenReply', 'guestReview', 'givenOfferReview', 'givenGuestReview'])->find((int) $bookingKey) : null;
        if ($booking === null || ! $this->user instanceof User || ! in_array($view, [self::GIVEN, self::RECEIVED], true)) {
            abort(404);
        }
        $owner = (int) $booking->host_id === (int) $this->user->getKey();
        $member = (int) $booking->user_id === (int) $this->user->getKey();
        if (! $owner && ! $member) {
            abort(404);
        }
        // Le sien : membre, sur le logement ; propriétaire, sa note. Sur lui : l'autre, s'il le lit déjà (à l'aveugle).
        $review = $view === self::GIVEN
            ? ($owner ? $booking->guestReview : $booking->offerReview)
            : ($owner ? $booking->offerReview : $booking->guestReview);
        if ($review === null || ($view === self::RECEIVED && ! app(BookingSpaceMenu::class)->readsOtherReview($booking, $this->user))) {
            abort(404);
        }
        $this->booking = $booking;
        $this->review = $review;
        $this->author = $view === self::RECEIVED ? ($owner ? $booking->user : $booking->host) : null;

        return $this;
    }

    /**
     * L'avis se lit comme une carte (`review()`, décision 2026-12-10-avis-lecture-carte). L'annonceur, sous l'avis d'un client :
     * sa réponse publique, à écrire ou à modifier (contrat 2026-12-29-repondre-publiquement-a-un-avis).
     */
    public function fields(): array
    {
        if (! $this->replies()) {
            return [];
        }

        return [
            Field::textarea('reply')
                ->label(__('offer::review.reply.mine'))
                ->placeholder(__('offer::review.reply.placeholder'))
                ->help(__('offer::review.reply.help'))
                ->default($this->reply()?->comment)
                ->required()
                ->maxLength(OfferReviewReply::COMMENT_MAX_LENGTH),
        ];
    }

    /** Lit-il ici l'avis d'un client auquel il peut répondre, ou dont il peut changer la réponse ? */
    private function replies(): bool
    {
        return $this->author !== null && $this->review instanceof OfferReview
            && Gate::forUser($this->user)->allows('replyToReview', $this->booking);
    }

    private function reply(): ?OfferReviewReply
    {
        return $this->review instanceof OfferReview ? $this->review->givenReply : null;
    }

    /**
     * La réponse sous l'avis : à lire pour le client ; pour l'annonceur, dans le champ, sauf retirée par l'équipe.
     *
     * @return array{title: string, text: string}|null
     */
    private function shownReply(): ?array
    {
        $reply = $this->reply();
        // Son avis caché de nouveau (délai allongé, séjour rétabli) : sa réponse aussi.
        if ($reply === null || $this->replies() || ! $this->review->isRevealed()) {
            return null;
        }
        if (! $reply->isRemoved()) {
            return ['title' => $reply->heading(app()->getLocale()), 'text' => (string) $reply->comment];
        }

        // Retirée : son auteur seul l'apprend.
        return $this->author === null ? null : ['title' => (string) __('offer::review.reply.mine'), 'text' => (string) __('offer::review.reply.removed_by_team')];
    }

    /** Les étoiles et la note, la date, puis le texte en entier, en italique (décision 2026-12-10-avis-lecture-carte). */
    public function review(): ?array
    {
        if ($this->review === null) {
            return null;
        }
        $text = trim((string) $this->review->comment);

        return [
            'rating' => round((float) $this->review->rating, 1),
            'date' => DisplayTime::date($this->review->created_at, 'll', app()->getLocale()),
            'text' => $text === '' ? null : $text,
            'reply' => $this->shownReply(),
        ];
    }

    /**
     * Ce que c'est, dans la barre : « Votre avis » (décision 2026-12-10-avis-photo-et-regle), « Avis de l'annonceur » ou
     * « Avis du membre » (décision 2026-12-10-avis-lecture-carte), comme le bloc de la page de la réservation.
     */
    public function navigationTitle(): ?string
    {
        return $this->booking === null ? null : self::label($this->booking, $this->user, $this->author === null);
    }

    /** Le titre du panneau de l'avis de `$booking` : le sien (`$mine`), ou celui de l'autre partie. */
    public static function label(Booking $booking, ?Authenticatable $user, bool $mine): string
    {
        if ($mine) {
            return ReviewPanel::panelTitle($booking, $user, readOnly: true);
        }
        $owner = $user !== null && (int) $booking->host_id === (int) $user->getAuthIdentifier();

        return (string) __($owner ? 'offer::booking.space.member_review' : 'offer::booking.space.host_review');
    }

    /** Sous le titre de la barre, le titre de l'offre (décision 2026-12-18-avis-titre-annonce-sous-la-barre). */
    public function navigationSubtitle(): ?string
    {
        // L'hôte qui relit sa note : le titre avant les dates, sous le voyageur (décision 2026-12-18-avis-hote-titre-avant-dates).
        return $this->ownerReads() ? null : ReviewPanel::navigationSubtitle($this->booking);
    }

    /** Plus de titre dans le contenu : le titre de l'offre est sous la barre ; un avis reçu, son auteur en tête. */
    public function title(): string
    {
        return '';
    }

    /** Sous l'en-tête, tout à gauche (décision 2026-12-22-entete-a-gauche). */
    public function titleAlign(): string
    {
        return 'start';
    }

    /**
     * Le séjour, à gauche sous l'en-tête (décision 2026-12-22-entete-a-gauche) ; l'hôte qui relit sa note : le titre de
     * l'offre avant les dates (décision 2026-12-18-avis-hote-titre-avant-dates).
     */
    public function subtitle(): ?string
    {
        if ($this->booking === null) {
            return null;
        }
        $title = $this->ownerReads() ? trim(ReviewPanel::title($this->booking)) : '';

        return implode("\n", array_filter([$title, ReviewPanel::lines($this->booking)]));
    }

    public function avatar(): ?array
    {
        if ($this->booking === null) {
            return null;
        }
        // Celui de l'autre : son auteur ; le sien, côté hôte : le voyageur noté (décision 2026-12-10-avis-hote-voyageur) ;
        // côté voyageur : la photo de l'offre.
        $person = $this->author ?? ($this->ownerReads() ? $this->booking->user : null);

        return $person === null ? ReviewPanel::avatar($this->booking) : ReviewPanel::personAvatar($this->booking, $person);
    }

    /** L'hôte lit son propre avis, sur le voyageur. */
    private function ownerReads(): bool
    {
        return $this->author === null && (int) $this->booking?->host_id === (int) $this->user?->getAuthIdentifier();
    }

    public function fitsContent(): bool
    {
        return true;
    }

    /** À lire seulement (le client, son propre avis, une réponse retirée) : pas de bouton. */
    public function hidesSubmit(): bool
    {
        return ! $this->replies();
    }

    public function submitLabel(): string
    {
        return $this->replies() ? (string) __('offer::review.reply.'.($this->reply() === null ? 'publish' : 'save')) : '';
    }

    public function submission(): Submission
    {
        // À lire seulement : rien à envoyer, le bouton est caché.
        if (! $this->replies()) {
            return Submission::toRoute('api.v1.auth.me', SuccessAction::BACK, '');
        }

        return Submission::toRoute(
            'api.v1.bookings.review-reply.save',
            SuccessAction::BACK,
            (string) __('offer::review.reply.'.($this->reply() === null ? 'published' : 'saved')),
            parameters: ['booking' => $this->booking->getKey()],
        );
    }

    /** « Supprimer la réponse », en rouge, sous le bouton, après confirmation. */
    public function afterSubmit(): array
    {
        if (! $this->replies() || $this->reply() === null) {
            return [];
        }

        return [
            FormAction::link((string) __('offer::review.reply.delete'))
                ->key('delete-reply')
                ->confirm((string) __('offer::review.reply.delete_confirm'))
                ->destructive()
                ->submission(Submission::toRoute('api.v1.bookings.review-reply.destroy', SuccessAction::BACK, (string) __('offer::review.reply.deleted'), destructive: true, parameters: ['booking' => $this->booking->getKey()])),
        ];
    }
}
