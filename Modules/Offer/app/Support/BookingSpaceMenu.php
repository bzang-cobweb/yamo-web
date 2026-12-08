<?php

namespace Modules\Offer\Support;

use App\Support\MediaUrl;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Modules\Auth\Models\User;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Forms\BookingAcceptForm;
use Modules\Offer\Forms\BookingCancelForm;
use Modules\Offer\Forms\BookingEditForm;
use Modules\Offer\Forms\BookingInviteReviewForm;
use Modules\Offer\Forms\BookingRefuseForm;
use Modules\Offer\Forms\BookingReviewGuestForm;
use Modules\Offer\Forms\OfferReviewForm;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Booking;
use Modules\Offer\Services\BookingThreadDetailsService;

/**
 * La page d'une demande (décision 2026-12-07-page-demande), servie comme un sous-menu du profil (`booking.12`), ouverte
 * par sa carte de « Mes réservations », de « Réservations reçues », du calendrier ou d'« Avis » :
 * - en tête, la photo et le titre du logement, le type et les dates, la pastille du statut ;
 * - ses lignes, à lire, en blocs : « Dates », l'adresse, « Contact » ou « Membre », « Prix », puis son avis donné ;
 * - « Discussion », le fil de la demande (ses étapes et ses messages) ; supprimé, une ligne le dit ;
 * - en bas, la décision selon les règles : « Accepter » et « Refuser », « Modifier » et « Annuler », « Annuler »,
 *   « Laisser / Modifier votre avis » ;
 * - le menu ⋮ : « Voir l'annonce », « Inviter à donner un avis ».
 * Seuls le membre et le propriétaire l'ouvrent ; un autre compte : `null` (404).
 */
final class BookingSpaceMenu
{
    public const PREFIX = 'booking';

    public function __construct(private readonly BookingThreadDetailsService $details) {}

    /** Le nom du sous-menu de la demande `$booking`. */
    public static function name(Booking|int|string $booking): string
    {
        return self::PREFIX.'.'.($booking instanceof Booking ? $booking->getKey() : $booking);
    }

    /** Le chemin de l'app qui l'ouvre. */
    public static function link(Booking|int|string $booking): string
    {
        return '/profile/menu/'.self::name($booking);
    }

    /** La page courte ouverte depuis le calendrier (décision 2026-12-07-calendrier-page-courte). */
    public static function calendarLink(Booking|int|string $booking): string
    {
        return self::link($booking).'.calendar';
    }

    /**
     * `12` : la page de la demande ; `12.calendar` : sa page courte, depuis le calendrier.
     *
     * @return array<string, mixed>|null
     */
    public function resolve(User $user, string $rest): ?array
    {
        [$key, $page] = array_pad(explode('.', $rest, 2), 2, null);
        if (! ctype_digit((string) $key) || ! in_array($page, [null, 'calendar'], true) || app(DomainRegistry::class)->active() === null) {
            return null;
        }
        $booking = Booking::query()->with(['offer.media', 'offer.user', 'offer.offerAddress', 'user', 'guestReview', 'offerReview'])->find((int) $key);
        $mine = $booking !== null && (int) $booking->user_id === (int) $user->getKey();
        $owner = $booking !== null && (int) $booking->offer?->user_id === (int) $user->getKey();
        if ($booking === null || $booking->offer === null || (! $mine && ! $owner)) {
            return null;
        }

        $locale = $user->preferredLocale();
        if ($page === 'calendar') {
            return $this->calendar($booking, $mine, $owner, $locale);
        }
        [$title] = OfferCardTitle::of($booking->offer, $locale);
        $full = $this->details->forThread((int) $booking->getKey(), [], $user);
        [$footer, $menu] = $this->actions($booking, $mine, $owner);

        return [
            'title' => (string) __('offer::booking.notify.card_title.'.$booking->type->value),
            'header' => [
                'image' => MediaUrl::onRequestHost($booking->offer->photoUrl('list')),
                'image_placeholder' => true,
                'title' => (string) $booking->offer->getTranslation('title', $locale) ?: $title,
                'subtitle' => $booking->type->label().' · '.$booking->period($locale),
                'subtitle_lines' => 1,
                'tags' => [$booking->statusTag()],
                // Sous la photo, « Voir l'offre », vers sa fiche (décision 2026-12-08-page-demande-voir-l-offre).
                'link' => ['key' => 'offer', 'label' => (string) __('offer::booking.space.view_offer', [], $locale), 'link' => '/offers/'.$booking->offer_id],
            ],
            'data' => [...$this->discussion($booking, $user), ...$this->lines($booking, $full, $user, $owner), ...$this->review($booking, $mine, $locale)],
            'footer' => $footer,
            'menu' => $menu,
        ];
    }

    /**
     * La page courte depuis le calendrier (décision 2026-12-07-calendrier-page-courte) : en tête, la photo et le nom du
     * membre, les dates et les personnes, la pastille du statut ; en bas, les mêmes boutons que la page de la demande ;
     * dans le menu ⋮, « Voir la demande ».
     *
     * @return array<string, mixed>
     */
    private function calendar(Booking $booking, bool $mine, bool $owner, string $locale): array
    {
        [$footer] = $this->actions($booking, $mine, $owner);

        return [
            'title' => (string) __('offer::booking.notify.card_title.'.$booking->type->value),
            'header' => [
                'image' => MediaUrl::onRequestHost($booking->user?->publicAvatarUrl('list')),
                'image_placeholder' => true,
                'title' => (string) $booking->user?->display_name,
                'subtitle' => implode(' · ', array_filter([
                    $booking->period($locale),
                    $booking->guests === null ? null : __('offer::booking.list.guests', ['count' => $booking->guests]),
                ])),
                'subtitle_lines' => 2,
                'tags' => [$booking->statusTag()],
            ],
            'data' => [],
            'footer' => $footer,
            'menu' => [['key' => 'booking', 'label' => (string) __('offer::booking.space.open'), 'link' => self::link($booking)]],
        ];
    }

    /**
     * « Discussion » : la page de sa dernière notification visible du lecteur, ses non lues en deuxième ligne ; rien si
     * son fil a été supprimé (décision 2026-12-07-fil-demande-supprime-apres-cloture).
     *
     * @return list<array<string, mixed>>
     */
    private function discussion(Booking $booking, User $user): array
    {
        $visible = fn () => DatabaseNotification::query()->where('thread', $booking->thread())
            ->where(fn ($reader) => $reader->where(fn ($received) => $received->where('notifiable_type', $user->getMorphClass())->where('notifiable_id', $user->getKey()))
                ->orWhere('user_id', $user->getKey()));
        $last = $visible()->latest('created_at')->latest('id')->value('id');
        // Plus de fil : une ligne le dit.
        if ($last === null) {
            return [['key' => 'discussion', 'label' => (string) __('offer::booking.space.discussion'), 'description' => (string) __('offer::booking.summary.subtitle'), 'info' => true]];
        }
        $unread = $visible()->where('notifiable_id', $user->getKey())->whereNull('read_at')->count();

        return [[
            'key' => 'discussion',
            'label' => (string) __('offer::booking.space.discussion'),
            'icon' => ['ios' => 'bubble.left.and.bubble.right', 'android' => 'forum'],
            'description' => $unread === 0 ? null : trans_choice('offer::booking.profile.unread_count', $unread, ['count' => $unread]),
            'link' => '/notifications/'.$last,
        ]];
    }

    /** Les lignes d'un bloc « Contact » (« Membre » pour le propriétaire). */
    private const CONTACT = ['member', 'phone', 'email', 'contact'];

    /** Les lignes d'un bloc « Prix ». */
    private const PRICE = ['price', 'rent', 'charges', 'deposit', 'advance', 'total'];

    /** Des lignes qui n'apparaissent pas : l'offre (dans l'en-tête), WhatsApp (le téléphone suffit). */
    private const SKIPPED = [OfferInfoLine::KEY, 'whatsapp', 'review'];

    /**
     * Ses lignes à lire, regroupées en blocs, une ligne « libellé : valeur » par information (décision
     * 2026-12-07-page-demande-regroupee) : « Dates » (dates, durée, personnes), l'adresse et ses indications, « Membre »
     * (chez le propriétaire, vers sa page) ou « Hôte » (chez le membre, vers la page du propriétaire), « Prix ». Le message
     * de la demande est dans la discussion.
     *
     * @param  array<string, mixed>  $full
     * @return list<array<string, mixed>>
     */
    private function lines(Booking $booking, array $full, User $user, bool $owner): array
    {
        $groups = ['dates' => [], 'address' => [], 'contact' => [], 'price' => []];
        $memberLink = null;
        foreach ((array) ($full['booking']['lines'] ?? []) as $line) {
            if (! is_array($line) || ! isset($line['label'], $line['value']) || in_array($line['key'] ?? null, self::SKIPPED, true)) {
                continue;
            }
            $key = (string) ($line['key'] ?? '');
            $group = match (true) {
                $key === 'address' => 'address',
                in_array($key, self::CONTACT, true) => 'contact',
                in_array($key, self::PRICE, true) => 'price',
                default => 'dates',
            };
            // Le membre (nom, coordonnées), chez le propriétaire seulement ; chez le membre, l'hôte à la place
            // (décision 2026-12-08-page-demande-membre-hote).
            if ($group === 'contact' && ! $owner) {
                continue;
            }
            if ($key === 'member' && is_string($line['link'] ?? null)) {
                $memberLink = $line['link'];
            }
            // L'adresse et le nom du membre, seuls : le titre du bloc les nomme déjà.
            $groups[$group][] = in_array($key, ['address', 'member'], true) ? (string) $line['value'] : $line['label'].' : '.$line['value'];
        }

        // Sous l'adresse, quand elle est montrée, ses indications (décision 2026-12-08-page-demande-indications).
        $indication = trim((string) $booking->offer?->indication(app()->getLocale()));
        if ($groups['address'] !== [] && $indication !== '') {
            $groups['address'][] = $indication;
        }

        $labels = [
            'dates' => (string) __('offer::booking.space.dates'),
            'address' => (string) __('offer::booking.lines.address'),
            'contact' => (string) __('offer::booking.lines.member'),
            'price' => (string) __('offer::booking.space.price'),
        ];
        $entries = [];
        foreach ($groups as $group => $values) {
            // Chez le membre, à la place du contact, l'hôte vers son profil.
            if ($group === 'contact' && ! $owner) {
                $entries = [...$entries, ...$this->host($booking, $user)];

                continue;
            }
            if ($values === []) {
                continue;
            }
            $link = $group === 'contact' && $memberLink !== null && str_starts_with($memberLink, '/') ? $memberLink : null;
            $entries[] = ['key' => 'group-'.$group, 'label' => $labels[$group], 'description' => implode("\n", $values), ...($link === null ? ['info' => true] : ['link' => $link])];
        }

        return $entries;
    }

    /**
     * « Hôte », chez le membre : le nom affiché du propriétaire, vers sa page s'il peut la voir (décisions
     * 2026-12-08-page-demande-membre-hote et 2026-12-07-visibilite-du-profil).
     *
     * @return list<array<string, mixed>>
     */
    private function host(Booking $booking, User $user): array
    {
        $host = $booking->offer?->user;
        if ($host === null) {
            return [];
        }
        $visible = Gate::forUser($user)->allows('viewMember', $host);

        return [['key' => 'group-host', 'label' => (string) __('offer::booking.space.host'), 'description' => (string) $host->display_name, ...($visible ? ['link' => '/members/'.$host->getKey()] : ['info' => true])]];
    }

    /**
     * Son avis donné, s'il en a un : le membre, sur le logement ; le propriétaire, sur le membre.
     *
     * @return list<array<string, mixed>>
     */
    private function review(Booking $booking, bool $mine, string $locale): array
    {
        $review = $mine ? $booking->offerReview : $booking->guestReview;
        if ($review === null) {
            return [];
        }
        $text = trim((string) $review->comment);

        return [[
            'key' => 'review',
            'label' => (string) __($mine ? 'offer::booking.lines.review' : 'offer::guest_review.mine'),
            'description' => Number::format((float) $review->rating, maxPrecision: 1, locale: $locale).' ★'.($text === '' ? '' : ' · '.$text),
            'info' => true,
        ]];
    }

    /**
     * Les boutons de la demande pour `$user`, dans l'ordre (le principal, puis le second) : ceux du bas de sa page, posés
     * aussi sur sa carte du calendrier (décision 2026-12-07-calendrier-boutons-sur-les-cartes).
     *
     * @return list<array{label: string, form: string, record: string, destructive?: bool}>
     */
    public function buttons(Booking $booking, User $user): array
    {
        $mine = (int) $booking->user_id === (int) $user->getKey();
        $owner = (int) $booking->offer?->user_id === (int) $user->getKey();
        [$footer] = $this->actions($booking, $mine, $owner);
        if ($footer === null) {
            return [];
        }
        $secondary = $footer['secondary'] ?? null;
        unset($footer['secondary']);

        return array_values(array_filter([$footer, $secondary]));
    }

    /**
     * En bas, la décision selon les règles ; le menu ⋮.
     *
     * @return array{0: array<string, mixed>|null, 1: list<array<string, mixed>>}
     */
    private function actions(Booking $booking, bool $mine, bool $owner): array
    {
        $record = (string) $booking->getKey();
        $form = fn (string $label, string $form, bool $destructive = false): array => ['label' => $label, 'form' => $form, 'record' => $record, ...($destructive ? ['destructive' => true] : [])];
        $awaiting = $booking->isAwaitingAnswer();
        $stayDone = $booking->type === BookingTypeEnum::STAY && $booking->isCompleted();
        $footer = null;

        if ($owner && $awaiting) {
            $footer = [...$form((string) __('offer::booking.profile.accept'), BookingAcceptForm::name()), 'secondary' => $form((string) __('offer::booking.profile.refuse'), BookingRefuseForm::name(), true)];
        } elseif ($mine && $awaiting) {
            $footer = [...$form((string) __('offer::booking.form.edit'), BookingEditForm::name()), 'secondary' => $booking->isCancellable() ? $form((string) __('offer::booking.cancel.button'), BookingCancelForm::name(), true) : null];
        } elseif ($mine && $booking->isCancellable()) {
            $footer = $form((string) __('offer::booking.cancel.button'), BookingCancelForm::name(), true);
        } elseif ($owner && $stayDone && ($booking->guestReview === null || $booking->guestReview->isEditable())) {
            $footer = $form((string) __('offer::guest_review.'.($booking->guestReview === null ? 'button' : 'edit_title')), BookingReviewGuestForm::name());
        } elseif ($mine && $stayDone && ! app(DomainRegistry::class)->require()->isSale($booking->offer) && ($booking->offerReview === null || $booking->offerReview->isEditable())) {
            $footer = $form((string) ($booking->offerReview === null ? __('offer::booking.review_cta') : __('offer::review.edit_title')), OfferReviewForm::name());
        }

        $menu = [['key' => 'public', 'label' => (string) __('offer::offer.space.public'), 'link' => '/offers/'.$booking->offer_id]];
        if ($owner && $booking->canInviteReview()) {
            $menu[] = ['key' => 'invite_review', 'label' => (string) __('offer::booking.invite_review.button'), 'form' => BookingInviteReviewForm::name(), 'record' => $record];
        }

        return [$footer, $menu];
    }
}
