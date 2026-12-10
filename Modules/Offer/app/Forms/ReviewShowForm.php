<?php

namespace Modules\Offer\Forms;

use App\Support\MediaUrl;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\DisplayTime;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Number;
use Modules\Auth\Models\User;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;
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
        return '/profile/'.self::name().'?record='.$booking->getKey().'.'.$view;
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function forRecord(string $key): static
    {
        [$bookingKey, $view] = array_pad(explode('.', $key, 2), 2, null);
        $booking = ctype_digit((string) $bookingKey) ? Booking::query()->with(['offer.user', 'user', 'offerReview', 'guestReview'])->find((int) $bookingKey) : null;
        if ($booking === null || ! $this->user instanceof User || ! in_array($view, [self::GIVEN, self::RECEIVED], true)) {
            abort(404);
        }
        $owner = (int) $booking->offer?->user_id === (int) $this->user->getKey();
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
        $this->author = $view === self::RECEIVED ? ($owner ? $booking->user : $booking->offer?->user) : null;

        return $this;
    }

    public function fields(): array
    {
        if ($this->review === null) {
            return [];
        }
        $locale = app()->getLocale();

        return array_values(array_filter([
            Field::text('rating')
                ->label(__('offer::review.rating'))
                ->default(Number::format((float) $this->review->rating, maxPrecision: 1, locale: $locale).' / 5')
                ->readonly(),
            Field::text('date')
                ->label(__('offer::review.show.date'))
                ->default(DisplayTime::date($this->review->created_at, 'll', $locale))
                ->readonly(),
            trim((string) $this->review->comment) === '' ? null : Field::textarea('comment')
                ->label(__('offer::review.comment'))
                ->default($this->review->comment)
                // Lu, pas saisi : sans compteur de caractères.
                ->maxLength(null)
                ->readonly(),
        ]));
    }

    /** Le sien : « Votre avis » dans la barre (décision 2026-12-10-avis-photo-et-regle) ; reçu : l'offre. */
    public function navigationTitle(): ?string
    {
        if ($this->author === null && $this->booking !== null) {
            return ReviewPanel::panelTitle($this->booking, $this->user, readOnly: true);
        }

        return $this->booking?->offer?->getTranslation('title', app()->getLocale());
    }

    /** Le sien : le titre de l'offre, sous sa photo ; un avis reçu : son auteur, en tête, comme sur la carte. */
    public function title(): string
    {
        return $this->author === null && $this->booking !== null ? ReviewPanel::title($this->booking) : '';
    }

    public function titleAlign(): string
    {
        return 'center';
    }

    /** Le sien : le séjour, sous le titre de l'offre (décision 2026-12-10-avis-photo-et-regle). */
    public function subtitle(): ?string
    {
        return $this->author === null && $this->booking !== null ? ReviewPanel::stay($this->booking) : null;
    }

    public function avatar(): ?array
    {
        $author = $this->author;
        if ($author === null) {
            return $this->booking === null ? null : ReviewPanel::avatar($this->booking);
        }

        return [
            'name' => (string) $author->display_name,
            'initials' => '',
            'photo' => MediaUrl::onRequestHost($author->publicAvatarUrl('list')),
            'online' => (bool) $author->is_online,
            'subtitle' => $this->booking === null ? null : $this->stay(),
        ];
    }

    private function stay(): string
    {
        return $this->booking->type->label().' '.$this->booking->period(app()->getLocale());
    }

    public function fitsContent(): bool
    {
        return true;
    }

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
