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
use Modules\Offer\Services\OfferAvailability;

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
     * `12` : la page de la demande ; `12.calendar` : sa page courte, depuis le calendrier ; `12.conflicts` : les demandes en
     * attente qui la chevauchent, avant « Accepter » (décision 2026-12-08-accepter-conflits-en-panneau).
     *
     * @return array<string, mixed>|null
     */
    public function resolve(User $user, string $rest): ?array
    {
        [$key, $page] = array_pad(explode('.', $rest, 2), 2, null);
        if (! ctype_digit((string) $key) || ! in_array($page, [null, 'calendar', 'conflicts'], true) || app(DomainRegistry::class)->active() === null) {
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
        if ($page === 'conflicts') {
            return $owner && $booking->isAwaitingAnswer() ? $this->conflicts($booking, $locale) : null;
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
            // La demande d'abord, puis « Discussion », puis son avis (décision 2026-12-08-discussion-en-dernier).
            'data' => [...$this->lines($booking, $full, $user, $owner), ...$this->review($booking, $mine, $owner, $locale), ...$this->otherReview($booking, $mine, $owner, $locale), ...$this->discussion($booking, $user)],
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
            // Son bloc « Votre avis », comme sur la page de la demande (décision 2026-12-08-bloc-avis-toujours).
            'data' => $this->review($booking, $mine, $owner, $locale),
            'footer' => $footer,
            'menu' => [['key' => 'booking', 'label' => (string) __('offer::booking.space.open'), 'link' => self::link($booking)]],
        ];
    }

    /**
     * Le panneau ouvert par « Accepter » quand d'autres demandes en attente la chevauchent (décision
     * 2026-12-08-accepter-conflits-en-panneau) : une ligne par demande (le membre, son type et ses dates), qui ouvre sa page ;
     * en bas, « Confirmer », le formulaire d'acceptation dans un panneau.
     *
     * @return array<string, mixed>
     */
    private function conflicts(Booking $booking, string $locale): array
    {
        $rows = app(OfferAvailability::class)->overlappingPending($booking)->load('user')->map(fn (Booking $other): array => [
            'key' => 'conflict-'.$other->getKey(),
            'label' => (string) $other->user?->display_name,
            'description' => $other->type->label().' · '.$other->period($locale),
            'link' => self::link($other),
        ])->values()->all();

        return [
            'title' => trans_choice('offer::booking.space.conflicts', count($rows), ['count' => count($rows)]),
            'data' => [
                // Ce qui arrive en acceptant : les autres sont refusées.
                ['key' => 'conflicts-note', 'label' => (string) __('offer::booking.space.conflicts_note'), 'info' => true],
                ...$rows,
            ],
            'footer' => ['label' => (string) __('offer::booking.space.confirm'), 'form' => BookingAcceptForm::name(), 'record' => (string) $booking->getKey(), 'opens_in' => 'sheet'],
            // Un panneau à la hauteur de ses lignes.
            'fit_content' => true,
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
        // Dans cet ordre : l'adresse, le membre ou l'hôte, les dates, le prix (décision 2026-12-08-page-demande-ordre-blocs).
        $groups = ['address' => [], 'contact' => [], 'dates' => [], 'price' => []];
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
            $opens = $link === null ? ['info' => true] : ['link' => $link];
            // Les dates de sa demande en attente : le bloc ouvre « Modifier » dans un panneau (décision
            // 2026-12-08-bloc-dates-modifier).
            if ($group === 'dates' && ! $owner && $booking->isAwaitingAnswer()) {
                $opens = ['form' => BookingEditForm::name(), 'record' => (string) $booking->getKey(), 'opens_in' => 'sheet'];
            }
            $entries[] = ['key' => 'group-'.$group, 'label' => $labels[$group], 'description' => implode("\n", $values), ...$opens];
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
    private function review(Booking $booking, bool $mine, bool $owner, string $locale): array
    {
        $review = $mine ? $booking->offerReview : $booking->guestReview;
        $form = $this->reviewForm($booking, $mine, $owner);
        // Ni donné ni à donner : pas de bloc.
        if ($review === null && $form === null) {
            return [];
        }
        $label = (string) __($mine ? 'offer::booking.lines.review' : 'offer::guest_review.mine');
        // Sans icône ; le bloc ouvre son formulaire dans un panneau, pour le donner ou le modifier, comme les autres blocs
        // leur lien (décisions 2026-12-08-bloc-avis-modifiable et 2026-12-08-bloc-avis-toujours) ; figé, une simple ligne.
        $opens = $form === null
            ? ['info' => true]
            : ['form' => $form, 'record' => (string) $booking->getKey(), 'opens_in' => 'sheet'];
        if ($review === null) {
            return [['key' => 'review', 'label' => $label, 'description' => (string) __($owner ? 'offer::guest_review.button' : 'offer::booking.review_cta'), ...$opens]];
        }
        $text = trim((string) $review->comment);

        // La note entre parenthèses dans le titre, le commentaire dessous (décision 2026-12-08-bloc-avis-note-en-titre).
        return [[
            'key' => 'review',
            'label' => $label.' ('.Number::format((float) $review->rating, maxPrecision: 1, locale: $locale).')',
            ...($text === '' ? [] : ['description' => $text]),
            ...$opens,
        ]];
    }

    /**
     * L'avis de l'autre partie, à lire (décision 2026-12-08-avis-de-l-autre-partie) : chez le propriétaire, « Avis du
     * membre » (son avis sur l'offre) ; tant qu'il manque, « Inviter à donner un avis » s'il peut l'être. Chez le membre,
     * « Avis du propriétaire » (sa note de voyageur), seulement donné.
     *
     * @return list<array<string, mixed>>
     */
    private function otherReview(Booking $booking, bool $mine, bool $owner, string $locale): array
    {
        $review = $owner ? $booking->offerReview : ($mine ? $booking->guestReview : null);
        $label = (string) __($owner ? 'offer::booking.space.member_review' : 'offer::booking.space.host_review');
        if ($review === null) {
            return $owner && $booking->canInviteReview()
                ? [['key' => 'other_review', 'label' => $label, 'description' => (string) __('offer::booking.invite_review.button'), 'form' => BookingInviteReviewForm::name(), 'record' => (string) $booking->getKey(), 'opens_in' => 'sheet']]
                : [];
        }
        // À l'aveugle : tant qu'il peut encore donner le sien, il ne lit pas celui de l'autre, seulement qu'il est donné
        // (décision 2026-12-08-avis-a-l-aveugle).
        $mineGiven = ($owner ? $booking->guestReview : $booking->offerReview) !== null;
        if (! $mineGiven && $this->reviewForm($booking, $mine, $owner) !== null) {
            return [['key' => 'other_review', 'label' => $label, 'description' => (string) __('offer::booking.space.review_hidden'), 'info' => true]];
        }
        $text = trim((string) $review->comment);

        return [[
            'key' => 'other_review',
            'label' => $label.' ('.Number::format((float) $review->rating, maxPrecision: 1, locale: $locale).')',
            ...($text === '' ? [] : ['description' => $text]),
            'info' => true,
        ]];
    }

    /**
     * Le formulaire de l'avis de `$booking`, s'il peut être donné ou modifié : séjour terminé, avis pas encore figé ; côté
     * membre, seulement si la règle l'y autorise (pas hors de la période d'affichage de l'offre, pas une vente, décision
     * 2026-12-08-bouton-avis-selon-le-droit).
     */
    private function reviewForm(Booking $booking, bool $mine, bool $owner): ?string
    {
        if ($booking->type !== BookingTypeEnum::STAY || ! $booking->isCompleted()) {
            return null;
        }
        if ($owner && ($booking->guestReview === null || $booking->guestReview->isEditable())) {
            return BookingReviewGuestForm::name();
        }
        if ($mine && Gate::forUser($booking->user)->allows('review', $booking)) {
            return OfferReviewForm::name();
        }

        return null;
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
        // Sur une carte du calendrier, les chevauchements se voient : « Accepter » ouvre son formulaire directement.
        [$footer] = $this->actions($booking, $mine, $owner, conflictsPanel: false);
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
    private function actions(Booking $booking, bool $mine, bool $owner, bool $conflictsPanel = true): array
    {
        $record = (string) $booking->getKey();
        // Chaque bouton ouvre son formulaire dans un panneau à sa hauteur (décision 2026-12-08-page-demande-boutons-en-panneau).
        $form = fn (string $label, string $form, bool $destructive = false): array => ['label' => $label, 'form' => $form, 'record' => $record, 'opens_in' => 'sheet', ...($destructive ? ['destructive' => true] : [])];
        $awaiting = $booking->isAwaitingAnswer();
        $footer = null;

        if ($owner && $awaiting) {
            // Des demandes en attente la chevauchent : « Accepter » les montre d'abord dans un panneau, « Confirmer » ouvre
            // ensuite le formulaire ; sinon, le formulaire directement (décision 2026-12-08-accepter-conflits-en-panneau).
            $accept = $conflictsPanel && app(OfferAvailability::class)->overlappingPending($booking)->isNotEmpty()
                ? ['label' => (string) __('offer::booking.profile.accept'), 'menu' => self::name($booking).'.conflicts', 'opens_in' => 'sheet']
                : $form((string) __('offer::booking.profile.accept'), BookingAcceptForm::name());
            $footer = [...$accept, 'secondary' => $form((string) __('offer::booking.profile.refuse'), BookingRefuseForm::name(), true)];
        } elseif ($mine && $booking->isCancellable()) {
            // « Modifier » n'est plus en bas : le bloc « Dates » l'ouvre (décision 2026-12-08-modifier-par-le-bloc-dates).
            $footer = $form((string) __('offer::booking.cancel.button'), BookingCancelForm::name(), true);
        } else {
            // Pas encore donné : « Laisser un avis » en bas aussi ; donné, il se modifie depuis son bloc (décision
            // 2026-12-08-avis-bouton-tant-que-pas-donne).
            $review = ($owner ? $booking->guestReview : $booking->offerReview) === null ? $this->reviewForm($booking, $mine, $owner) : null;
            // Le propriétaire : seulement une fois l'avis du membre donné ; avant, l'invitation (décision
            // 2026-12-08-laisser-avis-apres-le-membre).
            if ($owner && $booking->offerReview === null) {
                $review = null;
            }
            $leave = $review === null ? null : $form((string) __($owner ? 'offer::guest_review.button' : 'offer::booking.review_cta'), $review);
            // Chez le propriétaire, « Inviter à donner un avis » d'abord, « Laisser votre avis » à côté (décision
            // 2026-12-08-inviter-avis-prioritaire).
            $invite = $owner && $booking->canInviteReview() ? $form((string) __('offer::booking.invite_review.button'), BookingInviteReviewForm::name()) : null;
            $footer = $invite === null ? $leave : [...$invite, ...($leave === null ? [] : ['secondary' => $leave])];
        }

        // Le membre n'a pas de menu ⋮ : « Voir l'offre » est déjà dans l'en-tête (décision 2026-12-08-page-demande-membre-sans-menu).
        if (! $owner) {
            return [$footer, []];
        }
        // « Inviter à donner un avis » est dans le bloc « Avis du membre » (décision 2026-12-08-avis-de-l-autre-partie).
        $menu = [['key' => 'public', 'label' => (string) __('offer::offer.space.public'), 'link' => '/offers/'.$booking->offer_id]];

        return [$footer, $menu];
    }
}
