<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\DisplayTime;
use Bza\Form\Support\Form;
use Bza\Form\Support\ListItem;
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
use Modules\Offer\Support\ReviewCard;
use Modules\Offer\Support\ReviewPanel;
use Modules\Offer\Support\ReviewReport;

/**
 * Un avis lu en entier, dans un panneau à la hauteur de son contenu, depuis une carte de « Vos avis » ou « Avis annonceurs »
 * (décision 2026-12-10-avis-panneau, comme Booking.com) : l'offre dans la barre ; le client (pour l'annonceur) ou la photo de l'annonce, et le séjour ;
 * la note, la date et le texte, en lecture seule. `?record=<demande>.given|received` ; un avis encore caché (à l'aveugle) ou sans lien avec le compte : 404.
 */
class ReviewShowForm extends Form
{
    public const GIVEN = 'given';

    public const RECEIVED = 'received';

    /** Le panneau d'une carte qui l'ouvre : un formulaire servi, à la hauteur maximale. */
    public const PANEL = 'form.full';

    /** L'icône pour modifier sa réponse. */
    private const PENCIL = ['ios' => 'pencil', 'android' => 'edit'];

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

    /** L'avis se lit comme une carte (`review()`, décision 2026-12-10-avis-lecture-carte) : rien à remplir ici. */
    public function fields(): array
    {
        return [];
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
     * La réponse, juste sous l'avis, signée du nom de l'annonceur ; à sa droite, un crayon pour son auteur, un drapeau pour le
     * client (décision 2027-01-01-repondre-dans-son-panneau).
     *
     * @return array{title: string, text: string, date?: string|null, action?: array<string, mixed>|null}|null
     */
    private function shownReply(): ?array
    {
        $reply = $this->reply();
        // Son avis caché de nouveau (délai allongé, séjour rétabli) : sa réponse aussi.
        if ($reply === null || ! $this->review->isRevealed()) {
            return null;
        }
        $mine = $this->author !== null;
        $shown = ReviewCard::reply($reply);
        if ($reply->isRemoved()) {
            // Retirée : son auteur seul l'apprend.
            return $mine ? ['title' => $shown['title'], 'text' => (string) __('offer::review.reply.removed_by_team')] : null;
        }
        if ($mine) {
            return [...$shown, 'action' => $this->replies() ? $this->replyAction('edit', self::PENCIL) : null];
        }

        return [...$shown, 'action' => ReviewReport::flag($this->user instanceof User ? $this->user : null, $reply)];
    }

    /**
     * Le formulaire de sa réponse, par-dessus ce panneau : « Répondre », puis un crayon.
     *
     * @param  array{ios: string, android: string}|null  $icon
     * @return array<string, mixed>|null
     */
    private function replyAction(string $label, ?array $icon = null): ?array
    {
        return ListItem::icon((string) __('offer::review.reply.'.$label), $icon, ReviewReplyForm::name(), (string) $this->booking->getKey(), opensIn: AppScreen::SHEET);
    }

    /**
     * Les étoiles et la note, la date, puis le texte en entier, en italique (décision 2026-12-10-avis-lecture-carte) ; son
     * drapeau à droite. `answer` : « Répondre », en bouton fixe en bas, tant qu'il n'y a pas répondu.
     */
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
            'action' => ReviewReport::flag($this->user instanceof User ? $this->user : null, $this->review),
            'reply' => $this->shownReply(),
            'answer' => $this->replies() && $this->reply() === null ? $this->replyAction('write') : null,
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
        return ReviewPanel::navigationSubtitle($this->booking);
    }

    /** Plus de titre dans le contenu : le titre de l'offre est sous la barre. */
    public function title(): string
    {
        return '';
    }

    /** Sous l'en-tête, tout à gauche (décision 2026-12-22-entete-a-gauche). */
    public function titleAlign(): string
    {
        return 'start';
    }

    /** Le séjour, à gauche sous l'en-tête (décision 2026-12-22-entete-a-gauche). */
    public function subtitle(): ?string
    {
        return $this->booking === null ? null : ReviewPanel::lines($this->booking);
    }

    public function avatar(): ?array
    {
        if ($this->booking === null) {
            return null;
        }

        // L'hôte : le voyageur, qui a écrit ou qu'il a noté (décision 2026-12-10-avis-hote-voyageur). Le voyageur : la photo de
        // l'offre, son avis comme celui de l'annonceur (décision 2027-01-01-avis-de-l-annonceur-photo-du-logement).
        return $this->isOwner() && $this->booking->user !== null
            ? ReviewPanel::personAvatar($this->booking, $this->booking->user)
            : ReviewPanel::avatar($this->booking);
    }

    private function isOwner(): bool
    {
        return $this->booking !== null && (int) $this->booking->host_id === (int) $this->user?->getAuthIdentifier();
    }

    /** À la hauteur maximale (« ouvrir maintenant chaque avis […] sur un panel avec hauteur maximale »). */
    public function fitsContent(): bool
    {
        return false;
    }

    /** Son avis, le délai passé : il se supprime encore, tant que l'autre n'a pas donné le sien. */
    public function afterSubmit(): array
    {
        return $this->booking === null || $this->author !== null ? [] : ReviewPanel::deleteAction($this->booking, $this->user);
    }

    /** À lire seulement : pas de bouton d'envoi. */
    public function hidesSubmit(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return '';
    }

    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.auth.me', SuccessAction::BACK, '');
    }
}
