<?php

namespace Modules\Offer\Support;

use App\Support\MediaUrl;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\ListItem;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Forms\BookingAcceptForm;
use Modules\Offer\Forms\BookingCancelForm;
use Modules\Offer\Forms\BookingContestForm;
use Modules\Offer\Forms\BookingEditForm;
use Modules\Offer\Forms\BookingInviteReviewForm;
use Modules\Offer\Forms\BookingNoStayForm;
use Modules\Offer\Forms\BookingRefuseForm;
use Modules\Offer\Forms\BookingReviewGuestForm;
use Modules\Offer\Forms\OfferReviewForm;
use Modules\Offer\Forms\ReviewShowForm;
use Modules\Offer\Lists\OfferBrowseListing;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Booking;
use Modules\Offer\Services\BookingThreadDetailsService;

/**
 * La page d'une demande (décision 2026-12-07-page-demande), servie comme un sous-menu du profil (`booking.12`), ouverte
 * par sa carte de « Mes réservations », de « Réservations reçues », du calendrier ou d'« Avis » :
 * - en tête, la photo et le titre du logement, le type et les dates, la pastille du statut ;
 * - ses lignes, à lire, en blocs : « Dates », l'adresse, « Contact » ou « Membre », « Prix », puis son avis donné ;
 * - « Messages », le fil de la demande, juste après « Prix » ; sans fil, une ligne « Discussion » le dit ;
 * - en bas, la décision selon les règles : « Accepter » et « Refuser », « Modifier » et « Annuler », « Annuler »,
 *   « Laisser / Modifier votre avis » ;
 * - le menu ⋮ : « Voir l'annonce », « Inviter à donner un avis ».
 * Seuls le membre et le propriétaire l'ouvrent ; un autre compte : `null` (404).
 */
final class BookingSpaceMenu
{
    public const PREFIX = 'booking';

    public function __construct(private readonly BookingThreadDetailsService $bookingThreadDetailsService) {}

    /** Le nom du sous-menu de la demande `$booking`. */
    public static function name(Booking|int|string $booking): string
    {
        return self::PREFIX.'.'.($booking instanceof Booking ? $booking->getKey() : $booking);
    }

    /** Le chemin de l'app qui l'ouvre. */
    public static function link(Booking|int|string $booking): string
    {
        return AppScreen::page(self::name($booking));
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
        $booking = Booking::query()->with(['offer.media', 'offer.offerAddress', 'host', 'country', 'address', 'user', 'guestReview', 'offerReview', 'givenOfferReview', 'givenGuestReview'])->find((int) $key);
        $mine = $booking !== null && (int) $booking->user_id === (int) $user->getKey();
        $owner = $booking !== null && (int) $booking->host_id === (int) $user->getKey();
        if ($booking === null || (! $mine && ! $owner)) {
            return null;
        }

        $locale = $user->preferredLocale();
        if ($page === 'calendar') {
            return $this->calendar($booking, $mine, $owner, $locale);
        }
        [$title] = OfferCardTitle::of($booking->listing(), $locale);
        $full = $this->bookingThreadDetailsService->forThread((int) $booking->getKey(), [], $user);
        [$footer, $menu] = $this->actions($booking, $mine, $owner);
        // La discussion : une icône dans la barre du haut, ses non lues en pastille ; son fil supprimé, une ligne le dit
        // (décision 2026-12-08-discussion-dans-la-barre).
        [$discussionLines, $discussion] = $this->discussion($booking, $user);

        return [
            'title' => (string) __('offer::booking.notify.card_title.'.$booking->type->value),
            'header' => [
                'image' => MediaUrl::onRequestHost($booking->offer?->photoUrl('list')),
                'image_placeholder' => true,
                // La photo comme dans les panneaux d'avis : un rectangle aux coins arrondis (décision 2026-12-10-avis-photo-et-regle).
                'image_shape' => 'rounded',
                // Les photos de l'offre, en carrousel et en galerie, comme sa fiche (décision
                // 2026-12-18-reserves-app-espaces-et-galerie).
                ...($booking->offer?->headerPhotos() ?? ['photos' => [], 'gallery' => []]),
                'title' => (string) $booking->offerTitle($locale) ?: $title,
                // « Séjour du … au … », comme les cartes et les formulaires (décision 2026-12-10-page-reservation-dates).
                'subtitle' => $booking->threadSubtitle($locale),
                'subtitle_lines' => 1,
                // Le statut sur la photo, en haut à gauche, comme la page d'une annonce (« réservation page déplacer la pastille
                // sur l'image en haut à gauche », décision 2026-12-19-page-reservation-statut-sur-photo) ; dessous, l'échéance
                // d'une réservation acceptée (décision 2026-12-10-compte-a-rebours).
                ...(static fn (array $tags): array => ['image_tag' => $tags[0], 'tags' => array_slice($tags, 1)])($this->tags($booking, $locale)),
                // Sous la photo, « Voir l'offre », vers sa fiche (décision 2026-12-08-page-demande-voir-l-offre).
                // Seulement s'il peut l'ouvrir (contrat 2026-12-23-supprimer-ou-archiver-une-annonce).
                'link' => ($link = OfferInfoLine::link($booking->offer, $user)) === null ? null : ['key' => 'offer', 'label' => (string) __('offer::booking.space.view_offer', [], $locale), 'link' => $link],
            ],
            // La demande d'abord, puis « Discussion », puis son avis (décision 2026-12-08-discussion-en-dernier).
            // « Messages » juste après « Prix » (« ajouter un bloc messages dans page réservation après le bloc prix »).
            // Sous la date, avant les blocs : ce qui se lit d'abord (décision 2026-12-26-absence-en-texte-rouge).
            'data' => [...$this->noStay($booking, $mine, $owner), ...$this->afterPrice($this->lines($booking, $full, $user, $owner), [...$this->payment($booking, $mine), ...$this->messages($booking, $user), ...$discussionLines]), ...$this->documents($booking, $locale), ...$this->review($booking, $mine, $owner, $locale), ...$this->otherReview($booking, $mine, $owner, $locale)],
            'footer' => $footer,
            'menu' => $menu,
            'bar_action' => $discussion,
        ];
    }

    /**
     * La pastille du statut ; acceptée et pas terminée, l'échéance à côté, en rouge comme sur sa carte (« Dans 5 jours »,
     * « Demain », « Aujourd'hui », « En cours », décision 2026-12-10-compte-a-rebours).
     *
     * @return list<array{label: string, tone: string}>
     */
    private function tags(Booking $booking, string $locale): array
    {
        $countdown = $booking->countdown($locale);

        // Sa couleur selon sa proximité (décision 2026-12-17-echeance-couleurs).
        return $countdown === null ? [$booking->statusTag()] : [$booking->statusTag(), ['label' => $countdown, 'tone' => (string) $booking->countdownTone()]];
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
                    // « Séjour du … au … », comme partout (décision 2026-12-10-page-reservation-dates).
                    $booking->threadSubtitle($locale),
                    $booking->guests === null ? null : __('offer::booking.list.guests', ['count' => $booking->guests]),
                ])),
                'subtitle_lines' => 2,
                // Le statut, puis l'échéance d'une réservation acceptée (décision 2026-12-10-compte-a-rebours).
                'tags' => $this->tags($booking, $locale),
            ],
            // Son bloc « Votre avis », comme sur la page de la demande (décision 2026-12-08-bloc-avis-toujours).
            'data' => $this->review($booking, $mine, $owner, $locale),
            'footer' => $footer,
            'menu' => [['key' => 'booking', 'label' => (string) __('offer::booking.space.open'), 'link' => self::link($booking)]],
        ];
    }

    /**
     * « Discussion » : la page de sa dernière notification visible du lecteur, ses non lues en deuxième ligne ; rien si
     * elle n'a pas de conversation (décision 2026-12-08-conversations-nettoyage).
     *
     * @return array{0: list<array<string, mixed>>, 1: array{key: string, label: string, icon: array{ios: string, android: string}, link: string, badge: int|null}|null}
     */
    private function discussion(Booking $booking, User $user): array
    {
        // Sa conversation (chantier 2026-12-08-conversations) ; sans conversation, une ligne le dit.
        $link = $booking->conversationLinkFor(Conversation::TOPIC_BOOKING, $user);
        if ($link === null) {
            return [[['key' => 'discussion', 'label' => (string) __('offer::booking.space.discussion'), 'description' => (string) __('offer::booking.summary.subtitle'), 'info' => true]], null];
        }
        $unread = $booking->conversationUnreadFor(Conversation::TOPIC_BOOKING, $user);

        return [[], [
            'key' => 'discussion',
            'label' => (string) __('offer::booking.space.discussion'),
            'icon' => ['ios' => 'bubble.left.and.bubble.right', 'android' => 'forum'],
            'link' => $link,
            'badge' => $unread === 0 ? null : $unread,
        ]];
    }

    /**
     * Au client, tant que sa réservation acceptée n'est pas commencée : « Ne versez rien avant d'être sur place. »
     * (contrat 2026-12-22-suspension-et-reservations).
     *
     * @return list<array<string, mixed>>
     */
    private function payment(Booking $booking, bool $mine): array
    {
        return $mine && $booking->status === BookingStatusEnum::ACCEPTED && $booking->check_in?->isAfter($booking->localToday())
            ? [['key' => 'payment', 'label' => (string) __('offer::booking.payment.label'), 'description' => (string) __('offer::booking.payment.guest'), 'info' => true]]
            : [];
    }

    /**
     * « Voir d'autres annonces », le bouton du bas, au client d'une réservation qui n'a pas abouti sans que ce soit lui : la recherche,
     * dans la même région et pour le même type (décision 2026-12-25-autres-annonces-si-l-annonceur-dit-non ; elle filtre par région,
     * pas par ville).
     *
     * @return array<string, mixed>|null
     */
    private function otherOffers(Booking $booking, bool $mine): ?array
    {
        $region = $booking->address?->region;
        if (! $mine || $region === null || ! $booking->isLostForGuest()) {
            return null;
        }

        return [
            'label' => (string) __('offer::booking.other_offers'),
            'list' => OfferBrowseListing::name(),
            'filter' => ['region' => (string) $region->getKey(), ...app(DomainRegistry::class)->require()->sameTypeFilters($booking->listing())],
        ];
    }

    /**
     * « Messages » : le fil de la demande, « 2 messages non lus » en deuxième ligne ; sans icône, comme les autres liens de
     * la page (« dans réservation enlever icône sur les liens pour être conforme avec tous les liens », décision
     * 2026-12-19-reservation-liens-sans-icone) ; rien sans conversation (la ligne « Discussion » le dit).
     *
     * @return list<array<string, mixed>>
     */
    private function messages(Booking $booking, User $user): array
    {
        $link = $booking->conversationLinkFor(Conversation::TOPIC_BOOKING, $user);
        if ($link === null) {
            return [];
        }
        $unread = $booking->conversationUnreadFor(Conversation::TOPIC_BOOKING, $user);

        return [[
            'key' => 'messages',
            'label' => (string) __('offer::offer.space.messages'),
            ...($unread === 0 ? [] : ['description' => trans_choice('offer::booking.profile.unread_count', $unread, ['count' => $unread])]),
            'link' => $link,
        ]];
    }

    /**
     * `$insert` juste après le bloc « Prix » de `$lines` ; sans prix, à la fin.
     *
     * @param  list<array<string, mixed>>  $lines
     * @param  list<array<string, mixed>>  $insert
     * @return list<array<string, mixed>>
     */
    private function afterPrice(array $lines, array $insert): array
    {
        $at = array_search('group-price', array_column($lines, 'key'), true);
        $at = $at === false ? count($lines) : $at + 1;

        return [...array_slice($lines, 0, $at), ...$insert, ...array_slice($lines, $at)];
    }

    /** Les lignes d'un bloc « Contact » (« Membre » pour le propriétaire). */
    private const CONTACT = ['member', 'phone', 'email', 'contact'];

    /** Les lignes d'un bloc « Prix ». */
    private const PRICE = ['price', 'rent', 'charges', 'discount', 'deposit', 'advance', 'total'];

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
        // Dans cet ordre : l'adresse, les dates, le prix, puis le membre ou l'hôte (décision 2026-12-08-membre-apres-prix).
        $groups = ['address' => [], 'dates' => [], 'price' => [], 'contact' => []];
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
            // Le nom seul : son téléphone est sur sa page, ouverte par le bloc, une fois la réservation acceptée (« le
            // téléphone se voit […] quand on clique sur client ou annonceur », décision 2026-12-19-telephone-sans-email).
            if ($group === 'contact' && $key !== 'member') {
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
            // Le client, avec cette réservation : son panneau en tire son rôle (sa seule note comme client) et, acceptée, son
            // téléphone (décisions 2026-12-19-panneau-membre-note-du-role et 2026-12-19-telephone-de-cette-reservation).
            $link = $group === 'contact' && $memberLink !== null && str_starts_with($memberLink, '/') ? $memberLink.(str_starts_with($memberLink, '/members/') && ! str_contains($memberLink, '?') ? '?booking='.$booking->getKey() : '') : null;
            // Le client : sa page de membre dans un panneau, sans ses biens (décision 2026-12-12-profil-en-panneau).
            $opens = $link === null ? ['info' => true] : ['link' => $link, ...(str_starts_with($link, '/members/') ? ['opens_in' => 'sheet'] : [])];
            // Les dates de sa demande en attente : le bloc ouvre « Modifier » dans un panneau (décision
            // 2026-12-08-bloc-dates-modifier) ; tout son texte, départ, durée et personnes compris (2026-12-28-dates-entieres).
            if ($group === 'dates' && ! $owner && $booking->isAwaitingAnswer()) {
                $opens = ['form' => BookingEditForm::name(), 'record' => (string) $booking->getKey(), 'opens_in' => 'sheet', 'description_full' => true];
            }
            $entries[] = ['key' => 'group-'.$group, 'label' => $labels[$group], 'description' => implode("\n", $values), ...$opens];
            if ($group === 'contact') {
                $entries = [...$entries, ...$this->missed($booking)];
            }
        }

        // Après l'adresse (en tête sans adresse), une fois acceptée : les instructions d'arrivée du propriétaire
        // (décision 2026-12-10-instructions-d-arrivee).
        $after = array_search('group-address', array_column($entries, 'key'), true);
        $at = $after === false ? 0 : $after + 1;
        // Sa référence, en premier, comme en tête de son reçu (décisions 2026-12-12-reference-page-et-mails et
        // 2026-12-12-reference-en-premier).
        $reference = ($booking->reference ?? '') === '' ? [] : [['key' => 'group-reference', 'label' => (string) __('offer::booking.space.reference'), 'description' => (string) $booking->reference, 'info' => true]];

        return [...$reference, ...array_slice($entries, 0, $at), ...$this->arrival($booking), ...array_slice($entries, $at)];
    }

    /**
     * Sous « Client », tant que l'annonceur doit répondre : les absences de ce client (contrat 2026-12-26-absences-visibles). Un
     * bloc à part : l'app coupe à une ligne celui du client, qui s'ouvre.
     *
     * @return list<array<string, mixed>>
     */
    private function missed(Booking $booking): array
    {
        $sentence = $booking->isAwaitingAnswer() ? MissedBookings::sentence($booking->user, host: false, type: $booking->type) : null;

        return $sentence === null ? [] : [['key' => 'missed', 'label' => (string) __('offer::booking.missed.block'), 'description' => $sentence, 'info' => true]];
    }

    /**
     * Le séjour ou la visite n'a pas eu lieu : un texte rouge avant les blocs, qui dit au lecteur ce que l'autre, ou lui, a dit, et où
     * en est la contestation (décision 2026-12-26-absence-en-texte-rouge).
     *
     * @return list<array<string, mixed>>
     */
    private function noStay(Booking $booking, bool $mine, bool $owner): array
    {
        $reader = $mine ? $booking->user : ($owner ? $booking->host : null);
        $notice = $reader === null ? null : $booking->noStayNotice($reader);

        // `destructive` sans rien à ouvrir : l'app l'écrit en rouge, sans fond.
        return $notice === null ? [] : [['key' => 'no_stay', 'label' => $notice, 'info' => true, 'destructive' => true]];
    }

    private function canContest(Booking $booking, bool $mine, bool $owner): bool
    {
        $reader = $mine ? $booking->user : ($owner ? $booking->host : null);

        return $reader !== null && $booking->canContestNoStay($reader);
    }

    /**
     * Une réservation acceptée : « Ajouter au calendrier » (tant qu'elle n'est pas terminée) et « Reçu », des liens signés
     * ouverts dans le navigateur du téléphone (décision 2026-12-10-calendrier-et-recu).
     *
     * @return list<array<string, mixed>>
     */
    private function documents(Booking $booking, string $locale): array
    {
        if (! $booking->isAccepted()) {
            return [];
        }

        return array_values(array_filter([
            $booking->isCompleted() ? null : ['key' => 'calendar', 'label' => (string) __('offer::booking.space.add_to_calendar', [], $locale), 'link' => BookingLinks::calendar($booking, $locale)],
            ['key' => 'receipt', 'label' => (string) __('offer::booking.space.receipt', [], $locale), 'link' => BookingLinks::receipt($booking, $locale)],
        ]));
    }

    /**
     * « Arrivée » : les instructions d'arrivée de l'offre, une fois la réservation acceptée, au client et au propriétaire
     * (décision 2026-12-10-instructions-d-arrivee) ; rien sinon.
     *
     * @return list<array<string, mixed>>
     */
    private function arrival(Booking $booking): array
    {
        $text = trim((string) $booking->offer?->detail('arrival_instructions'));
        if ($text === '' || ! $booking->isAccepted()) {
            return [];
        }

        return [['key' => 'group-arrival', 'label' => (string) __('offer::booking.space.arrival'), 'description' => $text, 'info' => true]];
    }

    /**
     * « Annonceur », chez le membre : le nom affiché du propriétaire, vers sa page s'il peut la voir (décisions
     * 2026-12-08-page-demande-membre-hote, 2026-12-07-visibilite-du-profil et 2026-12-19-bloc-annonceur).
     *
     * @return list<array<string, mixed>>
     */
    private function host(Booking $booking, User $user): array
    {
        $host = $booking->host;
        if ($host === null) {
            return [];
        }
        // Suspendu ou supprimé : son nom seul, sauf pendant un séjour, pour son téléphone (décision 2026-12-22-membre-suspendu-sans-lien-profil).
        $visible = Gate::forUser($user)->allows('viewMember', $host) && $booking->opensMember($host);

        // Sa page de membre dans un panneau, sans ses biens (décision 2026-12-12-profil-en-panneau).
        return [['key' => 'group-host', 'label' => (string) __('offer::booking.space.host'), 'description' => (string) $host->display_name, ...($visible ? ['link' => '/members/'.$host->getKey().'?booking='.$booking->getKey(), 'opens_in' => 'sheet'] : ['info' => true])]];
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
        // Retiré par l'équipe : le bloc le dit et ouvre le fil « Avis retiré » (décision 2026-12-25-avis-retire-ouvre-son-fil) ; sans
        // fil (retiré par lui-même, de l'équipe), une simple ligne.
        if (($mine || $owner) && $booking->givenReview($owner)?->isRemoved() === true) {
            $thread = MemberMeasure::query()->where('kind', MemberMeasure::REVIEW_REMOVED)->where('booking_id', $booking->getKey())
                ->where('user_id', $booking->givenReview($owner)->user_id)->first()?->conversationFor();

            return [['key' => 'review', 'label' => (string) __($mine ? 'offer::booking.lines.review' : 'offer::guest_review.mine'), 'description' => (string) __('offer::review.removed_by_team'), ...($thread === null ? ['info' => true] : ['link' => $thread->appLink()])]];
        }
        // Ni donné ni à donner : pas de bloc.
        if ($review === null && $form === null) {
            return [];
        }
        $label = (string) __($mine ? 'offer::booking.lines.review' : 'offer::guest_review.mine');
        // Sans icône ; le bloc ouvre son formulaire dans un panneau, pour le donner ou le modifier, comme les autres blocs
        // leur lien (décisions 2026-12-08-bloc-avis-modifiable et 2026-12-08-bloc-avis-toujours) ; figé, une simple ligne.
        // Figé : le panneau de lecture de « Vos avis » (décision 2026-12-10-avis-panneau-reservation).
        $opens = match (true) {
            $form !== null => ['form' => $form, 'record' => (string) $booking->getKey(), 'opens_in' => 'sheet'],
            $review !== null => ['form' => ReviewShowForm::name(), 'record' => $booking->getKey().'.'.ReviewShowForm::GIVEN, 'opens_in' => 'sheet'],
            default => ['info' => true],
        };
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
     * « Avis de l'annonceur » (sa note de voyageur), seulement donné.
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
        if (! $this->readsOther($booking, $mine, $owner)) {
            // S'il ne peut pas donner le sien pour l'instant (blocage), on ne le lui promet pas à ce prix : la date.
            $hidden = $this->reviewForm($booking, $mine, $owner) === null
                ? __('offer::booking.space.review_hidden_until', ['date' => $booking->reviewDeadline()->locale($locale)->isoFormat('ll')])
                : __('offer::booking.space.review_hidden');

            return [['key' => 'other_review', 'label' => $label, 'description' => (string) $hidden, 'info' => true]];
        }
        $text = trim((string) $review->comment);

        // Lisible : il s'ouvre dans le panneau de « Avis annonceurs » (décision 2026-12-10-avis-autre-partie-panneau).
        return [[
            'key' => 'other_review',
            'label' => $label.' ('.Number::format((float) $review->rating, maxPrecision: 1, locale: $locale).')',
            ...($text === '' ? [] : ['description' => $text]),
            'form' => ReviewShowForm::name(),
            'record' => $booking->getKey().'.'.ReviewShowForm::RECEIVED,
            'opens_in' => 'sheet',
        ]];
    }

    /**
     * `$user` lit-il l'avis de l'autre partie sur `$booking` ? À l'aveugle : une fois le sien donné, ou quand il ne peut
     * plus le donner (décision 2026-12-08-avis-a-l-aveugle) ; la même règle sur la page et dans « Mes avis ».
     */
    public function readsOtherReview(Booking $booking, User $user): bool
    {
        return $this->readsOther($booking, (int) $booking->user_id === (int) $user->getKey(), (int) $booking->host_id === (int) $user->getKey());
    }

    /**
     * Le lien du formulaire de l'avis de `$user` sur `$booking`, tant qu'il peut le donner ou le modifier (pas encore figé) ;
     * `null` sinon. La même règle que son bloc sur la page (décision 2026-12-10-avis-panneau).
     */
    public function reviewFormLink(Booking $booking, User $user): ?string
    {
        $form = $this->reviewForm($booking, (int) $booking->user_id === (int) $user->getKey(), (int) $booking->host_id === (int) $user->getKey());

        return $form === null ? null : AppScreen::form($form, $booking->getKey());
    }

    private function readsOther(Booking $booking, bool $mine, bool $owner): bool
    {
        // La date limite, pas ses droits du moment : bloquer l'autre puis le débloquer ne montre rien avant.
        return $booking->givenReview($owner) !== null || ! $booking->reviewsOpen();
    }

    /**
     * Le formulaire de l'avis de `$booking`, s'il peut être donné ou modifié : séjour terminé, avis pas encore figé ; côté
     * membre, seulement si la règle l'y autorise (pas hors de la période d'affichage de l'offre, pas une vente, décision
     * 2026-12-08-bouton-avis-selon-le-droit).
     */
    private function reviewForm(Booking $booking, bool $mine, bool $owner): ?string
    {
        if (! $booking->canWriteReview($owner)) {
            return null;
        }
        if ($owner) {
            return BookingReviewGuestForm::name();
        }
        if ($mine && Gate::forUser($booking->user)->allows('review', $booking)) {
            return OfferReviewForm::name();
        }

        return null;
    }

    /**
     * « Laisser un avis » pour `$user`, selon la règle des avis : le séjour terminé, son avis pas encore donné (donné, il se
     * modifie depuis son bloc, décision 2026-12-08-avis-bouton-tant-que-pas-donne) ; le propriétaire peut noter le premier
     * (décision 2026-12-12-noter-le-client-en-premier). Servi dans « Avis à donner » ; pour un bouton, `reviewCardButton`.
     *
     * @return array{label: string, form: string, link: string}|null
     */
    public function reviewButton(Booking $booking, User $user): ?array
    {
        return $this->leaveReview($booking, (int) $booking->user_id === (int) $user->getKey(), (int) $booking->host_id === (int) $user->getKey());
    }

    /**
     * Le bouton d'avis d'une carte, comme en bas de la page : chez le propriétaire, aucun tant qu'il peut encore inviter le
     * client à donner le sien (décision 2026-12-24-un-seul-bouton-d-avis).
     *
     * @return array{label: string, form: string, link: string}|null
     */
    public function reviewCardButton(Booking $booking, User $user): ?array
    {
        return (int) $booking->host_id === (int) $user->getKey() && $booking->canInviteReview() ? null : $this->reviewButton($booking, $user);
    }

    /**
     * « Laisser un avis » sur la carte d'un séjour passé, quand `$user` peut le donner, selon la même règle que le bouton
     * de sa page ; ouvre le formulaire dans un panneau (décision 2026-12-12-laisser-un-avis-sur-les-cartes).
     */
    public function addReviewAction(ListItem $item, Booking $booking, ?User $user): ListItem
    {
        $button = $user instanceof User ? $this->reviewCardButton($booking, $user) : null;
        if ($button !== null) {
            $item->action($button['label'], 'primary', form: $button['form'], record: (string) $booking->getKey(), opensIn: 'sheet');
        }

        return $item;
    }

    /** Un formulaire d'avis : celui de l'hôte sur le membre, ou du membre sur l'offre. */
    public static function isReviewForm(string $form): bool
    {
        return in_array($form, [BookingReviewGuestForm::name(), OfferReviewForm::name()], true);
    }

    /** @return array{label: string, form: string, link: string}|null */
    private function leaveReview(Booking $booking, bool $mine, bool $owner): ?array
    {
        if ($booking->givenReview($owner) !== null) {
            return null;
        }
        // Le propriétaire note le membre quand il veut, même le premier : chacun ne lit l'avis de l'autre qu'une fois le
        // sien donné (décision 2026-12-12-noter-le-client-en-premier).
        $form = $this->reviewForm($booking, $mine, $owner);
        if ($form === null) {
            return null;
        }

        return [
            'label' => (string) __($owner ? 'offer::guest_review.button' : 'offer::booking.review_cta'),
            'form' => $form,
            'link' => AppScreen::form($form, $booking->getKey()),
        ];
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
        $owner = (int) $booking->host_id === (int) $user->getKey();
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
        // Chaque bouton ouvre son formulaire dans un panneau à sa hauteur (décision 2026-12-08-page-demande-boutons-en-panneau).
        $form = fn (string $label, string $form, bool $destructive = false): array => ['label' => $label, 'form' => $form, 'record' => $record, 'opens_in' => 'sheet', ...($destructive ? ['destructive' => true] : [])];
        $awaiting = $booking->isAwaitingAnswer();
        $footer = null;

        if ($owner && $awaiting) {
            // Les demandes en conflit sont nommées dans la note du formulaire (décision 2026-12-08-conflits-dans-la-note).
            $footer = [...$form((string) __('offer::booking.profile.accept'), BookingAcceptForm::name()), 'secondary' => $form((string) __('offer::booking.profile.refuse'), BookingRefuseForm::name(), true)];
        } elseif ($mine ? $booking->isCancellable() : $owner && $booking->isAcceptedNotStarted()) {
            // « Modifier » n'est plus en bas : le bloc « Dates » l'ouvre (décision 2026-12-08-modifier-par-le-bloc-dates).
            $footer = $form((string) __('offer::booking.cancel.button'), BookingCancelForm::name(), true);
        } elseif (($mine || $owner) && $booking->isNoStayDeclarable()) {
            // Commencé, et dans les deux jours : il n'a pas eu lieu (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
            $footer = $form($booking->noStayText('buttons.'.($owner ? 'host' : 'guest')), BookingNoStayForm::name(), true);
        } elseif ($this->canContest($booking, $mine, $owner)) {
            $footer = $form((string) __('offer::booking.no_stay.contest'), BookingContestForm::name());
        } else {
            $review = $this->leaveReview($booking, $mine, $owner);
            $leave = $review === null ? null : $form($review['label'], $review['form']);
            // Chez le propriétaire, un seul bouton : « Inviter à donner un avis » tant que le client peut l'être, « Laisser
            // votre avis » ensuite ; avant, il note le client depuis le bloc « Votre avis » (décision
            // 2026-12-24-un-seul-bouton-d-avis).
            $invite = $owner && $booking->canInviteReview() ? $form((string) __('offer::booking.invite_review.button'), BookingInviteReviewForm::name()) : null;
            $footer = $invite ?? $leave ?? $this->otherOffers($booking, $mine);
        }

        // Pas de menu ⋮, ni chez le membre ni chez le propriétaire : « Voir l'offre » est dans l'en-tête, « Inviter à donner
        // un avis » dans le bloc « Avis du membre » (décisions 2026-12-08-page-demande-membre-sans-menu et
        // 2026-12-08-page-demande-sans-menu).
        return [$footer, []];
    }
}
