<?php

namespace Modules\Offer\Lists;

use App\Support\MediaUrl;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Locales;
use Bza\Form\Support\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\DatabaseNotification;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Forms\IdentityForm;
use Modules\Auth\Models\User;
use Modules\Location\Support\CurrentCountry;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Enums\WishlistKindEnum;
use Modules\Offer\Forms\OfferForm;
use Modules\Offer\Lists\Concerns\FiltersOffers;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\WishlistItem;
use Modules\Offer\Notifications\OfferNotificationFilter;
use Modules\Offer\Services\OfferCalendar;
use Modules\Subscription\Lists\OfferPricingListing;
use Modules\Subscription\Support\ExtendAction;

/**
 * Les offres du compte (« Mes logements »), ouvertes depuis le menu du profil :
 * titre, statut et prix ; recherche dans le titre ; création, édition et retrait
 * (décision 2026-11-18-offres-et-domaines). Sans domaine choisi, la liste
 * n'existe pas.
 */
class OfferListing extends Listing
{
    use FiltersOffers;

    public static function name(): string
    {
        return 'offer.mine';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function title(): string
    {
        return app(DomainRegistry::class)->require()->mineLabel();
    }

    /**
     * Sous les filtres, en titre, le nombre de la liste, recherche et filtres compris, comme dans « Demandes
     * reçues » (décision 2026-11-22-listes-nombre-en-tete).
     *
     * @return array{title: string|null, subtitle: string|null}
     */
    public function headingFor(array $filters, ?string $search = null): array
    {
        $count = $this->countFor($search, $filters);

        return ['title' => trans_choice('offer::offer.list.count', $count, ['count' => $count]), 'subtitle' => null];
    }

    public function emptyText(): string
    {
        return __('offer::offer.list.empty');
    }

    /**
     * Voir, Éditer, Calendrier, Retirer : dans un menu déroulant (décision 2026-11-21-actions-en-menu).
     */
    public function actionsMenu(): bool
    {
        return true;
    }

    /**
     * La barre du bas de l'espace propriétaire (décision 2026-12-02-barre-mes-offres) : « Mes offres », cette liste, et
     * les notifications de ses offres (demandes reçues, messages reçus, avis), filtrées par `my_offers`.
     */
    public function sectionTabsFor(array $filters): array
    {
        return [
            ['key' => 'offers', 'label' => $this->title(), 'icon' => ['ios' => 'building.2', 'android' => 'apartment'], 'list' => self::name(), 'filter' => []],
            // Le calendrier de toutes ses offres, un mois et ses demandes (décision 2026-12-02-calendrier-mes-offres).
            [
                'key' => 'calendar',
                'label' => __('offer::booking.calendar.title'),
                'icon' => ['ios' => 'calendar', 'android' => 'event'],
                'screen' => 'calendar',
                'endpoint' => '/v1/my-offers/calendar',
                'filter' => [],
            ],
            [
                'key' => 'notifications',
                'label' => __('offer::offer.section.notifications'),
                'icon' => ['ios' => 'bell', 'android' => 'notifications'],
                'screen' => 'notifications',
                'filter' => [OfferNotificationFilter::MY_OFFERS => '1'],
                // Un point sur la cloche dès qu'une notification reçue sur ses offres n'est pas lue (décision
                // 2026-12-02-pastille-barre-mes-offres).
                'dot' => $this->hasUnreadOnMyOffers(),
            ],
        ];
    }

    /** A-t-il une notification reçue sur l'une de ses offres, pas encore lue ? */
    private function hasUnreadOnMyOffers(): bool
    {
        if (! $this->user instanceof User) {
            return false;
        }
        $mine = Offer::query()->withTrashed()->where('user_id', $this->user->getKey())->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();

        return $mine !== [] && $this->user->unreadNotifications()->whereIn('data->offer_id', $mine)->exists();
    }

    /**
     * « Ajouter » dans le menu ⋮ de la barre du haut, plus en bouton en bas (décision 2026-12-02-mes-offres-ajouter-en-menu) :
     * le formulaire en page entière, comme avant (il est long, à étapes). Pas proposé à qui ne peut pas créer, ni au-delà
     * d'une offre quand le domaine l'impose ; pas encore identifié, l'identification.
     */
    public function headerActionsFor(array $filters): array
    {
        $form = $this->addForm();
        // « Tarifs » : la page des abonnements dans un panneau (décision 2026-12-04-tarifs-en-panneau), sur l'onglet des offres (décision 2026-12-04-menu-abonnements).
        $pricing = $this->headerAction(__('subscription::subscription.pricing.menu'), list: OfferPricingListing::name());

        return $form === null ? [$pricing] : [$this->headerAction($form['label'], link: '/profile/'.$form['form']), $pricing];
    }

    /**
     * Le formulaire qu'ouvre « Ajouter », et son libellé ; `null` s'il ne peut pas ajouter.
     *
     * @return array{label: string, form: string}|null
     */
    private function addForm(): ?array
    {
        $domain = app(DomainRegistry::class)->require();

        // Pas encore identifié : l'identification, seule condition qui lui manque pour ajouter (décision
        // 2026-11-29-offres-des-membres-identifies).
        if ($this->user instanceof User && ! $this->user->isIdentified() && $domain->membersCreateOffers() && $this->user->hasRole(RoleEnum::MEMBER)) {
            return ['label' => __('offer::offer.identify_to_add'), 'form' => IdentityForm::name()];
        }

        if ($this->user === null || ! $this->user->can('create', Offer::class)
            || ($domain->onePerAccount() && Offer::query()->where('user_id', $this->user->getAuthIdentifier())->where('country_id', CurrentCountry::require()->getKey())->exists())) {
            return null;
        }

        return ['label' => __('offer::offer.add_in_menu'), 'form' => OfferForm::name()];
    }

    /** Les statuts de demande du filtre « Demande » (décision 2026-11-22-logements-filtre-statut-demande). */
    private const BOOKING_STATUSES = [BookingStatusEnum::PENDING, BookingStatusEnum::ACCEPTED, BookingStatusEnum::REFUSED, BookingStatusEnum::CANCELLED, BookingStatusEnum::EXPIRED, BookingStatusEnum::COMPLETED];

    /**
     * Le statut de l'annonce, ses demandes, puis la région, le type de bien et le type de location, parmi ses propres
     * offres (décisions 2026-11-19-contrat-reservations-logements-profil et 2026-12-02-mes-offres-filtres).
     */
    public function filters(): array
    {
        return [
            // En puces, plusieurs à la fois (décision 2026-11-27-statuts-en-puces).
            Field::chips('status')
                ->label(__('offer::booking.profile.offer_status'))
                ->options(OfferStatusEnum::options()),
            // Les logements qui ont au moins une demande dans ce statut : en attente, acceptée, refusée, annulée, expirée
            // (décision 2026-11-22-logements-filtre-statut-demande).
            Field::chips('booking_status')
                ->label(__('offer::booking.profile.filter_booking_status'))
                ->options(collect(self::BOOKING_STATUSES)->mapWithKeys(fn (BookingStatusEnum $status): array => [$status->value => $status->label()])->all()),
            // Des filtres de la Recherche, seulement ceux qui organisent le travail d'un propriétaire : la région, le type
            // de bien et le type de location (décision 2026-12-02-mes-offres-filtres).
            ...array_values(array_filter(
                $this->offerFilters($this->mine(), withIdentified: false),
                fn (Field $field): bool => in_array($field->name, self::SEARCH_FILTERS_KEPT, true),
            )),
        ];
    }

    /** Les filtres de la Recherche gardés dans « Mes offres » (décision 2026-12-02-mes-offres-filtres). */
    private const SEARCH_FILTERS_KEPT = ['region', 'property_type', 'rental_type'];

    protected function applyFilters(Builder $query, array $filters): void
    {
        // Un statut d'annonce ou plusieurs (puces).
        $statuses = array_values(array_filter(array_map('strval', (array) ($filters['status'] ?? [])), fn (string $status): bool => $status !== ''));
        if ($statuses !== []) {
            $query->whereIn('status', $statuses);
        }
        // Les logements qui ont une demande dans l'un des statuts choisis. En attente : sans les expirées ; expirée :
        // enregistrée ou en attente et passée ; acceptée : pas encore terminée ; terminée : enregistrée ou acceptée et
        // passée (décision 2026-11-22-logements-filtre-terminee).
        $bookingStatuses = array_values(array_filter(
            array_map(fn (mixed $status): ?BookingStatusEnum => BookingStatusEnum::tryFrom((string) $status), (array) ($filters['booking_status'] ?? [])),
            fn (?BookingStatusEnum $status): bool => $status !== null && in_array($status, self::BOOKING_STATUSES, true),
        ));
        if ($bookingStatuses !== []) {
            $query->whereHas('bookings', function (Builder $bookings) use ($bookingStatuses): void {
                $bookings->where(function (Builder $any) use ($bookingStatuses): void {
                    foreach ($bookingStatuses as $status) {
                        $any->orWhere(fn (Builder $one) => match ($status) {
                            BookingStatusEnum::PENDING => $one->awaitingAnswer(),
                            BookingStatusEnum::EXPIRED => $one->expired(),
                            BookingStatusEnum::ACCEPTED => $one->where('status', BookingStatusEnum::ACCEPTED)->whereNot(fn (Builder $past) => $past->completed()),
                            BookingStatusEnum::COMPLETED => $one->completed(),
                            default => $one->where('status', $status),
                        });
                    }
                });
            });
        }
        $this->applyOfferFilters($query, $filters);
    }

    /**
     * Ses offres dans le pays courant.
     *
     * @return Builder<Offer>
     */
    private function mine(): Builder
    {
        return Offer::query()
            ->where('user_id', $this->user?->getAuthIdentifier())
            ->where('country_id', CurrentCountry::require()->getKey());
    }

    /**
     * @return Builder<Offer>
     */
    public function query(): Builder
    {
        // Les siennes, dans le pays courant (décision 2026-11-18-espace-pays).
        return $this->mine()
            // Le pays : la devise du prix (décision 2026-11-25-devise-du-pays).
            // Son abonnement en attente de paiement (décision 2026-12-03-abonnements).
            ->with(['media', 'address', 'country', 'pendingSubscriptions'])
            // Moyenne, nombre et dernier avis (décision 2026-11-19-contrat-avis-offres).
            ->withReviewSummary()
            // Les demandes en attente, pour le compteur de la carte.
            // Sans les expirées (décision 2026-11-22-statuts-terminee-expiree).
            // Une demande en cours bloque « Dépublier » (décision 2026-11-23-publier-depublier-menu), sans requête par carte.
            ->withExists(['bookings as has_open_bookings' => fn (Builder $bookings) => $bookings->open()])
            ->withCount(['bookings as pending_bookings_count' => fn (Builder $bookings) => $bookings->awaitingAnswer()])
            // Ses notifications non lues de ce logement, quel que soit le statut de la demande, une demande (un fil)
            // comptant pour une, pour le second compteur (décision 2026-11-21-compteur-non-lues-sans-statut).
            ->addSelect(['unread_notifications_count' => DatabaseNotification::query()
                ->selectRaw('count(distinct thread)')
                ->where('notifiable_type', (new User)->getMorphClass())
                ->where('notifiable_id', $this->user?->getAuthIdentifier())
                ->whereNull('read_at')
                ->whereNotNull('thread')
                ->whereColumn('data->offer_id', 'offers.id')])
            // Les membres qui l'ont gardée dans une liste nommée, chacun une fois (décision 2026-12-02-mes-offres-avis-favoris).
            ->addSelect(['saved_count' => WishlistItem::query()
                ->join('wishlists', 'wishlists.id', '=', 'wishlist_items.wishlist_id')
                ->where('wishlists.kind', WishlistKindEnum::CUSTOM->value)
                ->whereColumn('wishlist_items.offer_id', 'offers.id')
                ->selectRaw('count(distinct wishlists.user_id)')])
            ->orderBy('id');
    }

    /** « Rue Njo-Njo, 00237 Douala » : la rue, le code postal et la ville, sans le pays ; sans adresse, `null`. */
    private function addressLine(Offer $offer): ?string
    {
        $address = $offer->address;
        if ($address === null) {
            return null;
        }

        return implode(', ', array_filter([trim((string) $address->street), trim($address->zip.' '.$address->city)], fn (string $part): bool => $part !== '')) ?: null;
    }

    public function searchPlaceholder(): string
    {
        // « Rechercher… », le même partout (décision 2026-11-22-recherche-placeholder-unique).
        return __('form::mobile.form.search');
    }

    protected function search(Builder $query, string $term): void
    {
        // Le titre, toutes langues confondues.
        $this->orWhereContains($query, array_map(fn (string $locale): string => "title->{$locale}", Locales::values()), $term);
    }

    public function item(Model $record): ListItem
    {
        /** @var Offer $record */
        // « 60 000 FCFA / jour » : le prix et son unité, selon le domaine.
        $price = app(DomainRegistry::class)->require()->formattedPrice($record, app()->getLocale());

        $locale = $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();

        // Le titre saisi ; dessous, la ligne du type (« Location meublée · Studio · Douala »), comme à
        // l'accueil (décision 2026-11-21-cartes-titre-saisi-ligne-type).
        $domain = app(DomainRegistry::class)->require();
        [$title, $line] = OfferCardTitle::composedFirst($record, $locale);

        // Sa période d'affichage est dans la pastille, plus dans la ligne (décisions 2026-12-03-offre-publiee-jusqu-au et
        // 2026-12-03-mes-offres-periode-affichage).
        ['label' => $status, 'tone' => $tone] = $this->statusTag($record, $locale);

        // En gras, « Publiée · 80 000 FCFA / mois » (décision 2026-11-19-item-titre-saisi-details).
        // La note, tant qu'elle est publiée.
        $item = ListItem::make($record->getKey(), $title, $line)
            ->image(MediaUrl::onRequestHost($record->photoUrl('list')))
            // La note et le nombre d'avis après une seule étoile, « ★ 4,8 (12) », comme les autres pastilles (décisions
            // 2026-12-02-mes-offres-avis-favoris et 2026-12-04-note-une-etoile).
            ->rating($record->showsReviews() ? $record->reviews_avg_rating : null, (int) $record->reviews_count, showCount: true, singleStar: true)
            // Le statut en pastille de couleur (décision 2026-11-19-statut-carte-logement), sur la photo à la
            // place du cœur : le propriétaire ne met pas son logement en favori (décision 2026-11-21-statut-a-la-place-du-coeur).
            ->tag($status, $tone, onImage: true)
            ->highlight(implode(' · ', array_filter([...$domain->itemDetails($record), $price])))
            // Ses vues, pour le propriétaire seul : un œil et le nombre (décisions 2026-11-25-compteurs-offres et
            // 2026-11-25-vues-oeil).
            // À droite des étoiles, sur leur ligne (décision 2026-12-02-mes-offres-adresse-vues).
            ->views((int) $record->views_count, trans_choice('offer::offer.list.views', (int) $record->views_count, ['count' => (int) $record->views_count], $locale), besideRating: true)
            // Combien de membres l'ont gardée dans une liste, à côté des vues (décision 2026-12-02-mes-offres-avis-favoris).
            ->saves((int) $record->saved_count, trans_choice('offer::offer.list.saves', (int) $record->saved_count, ['count' => (int) $record->saved_count], $locale), besideRating: true)
            // Son adresse, sous le titre saisi, sans le pays : la liste est celle du pays courant (décisions
            // 2026-12-02-mes-offres-adresse-vues et 2026-12-02-mes-offres-avis-favoris).
            ->detail($this->addressLine($record))
            ->edit(OfferForm::name())
            // Toucher la carte ouvre sa fiche, brouillon compris ; « Éditer » est dans le menu (décision
            // 2026-11-22-logements-carte-vers-fiche).
            ->link('/offers/'.$record->getKey())
            // « Voir » : sa fiche (décision 2026-12-04-barre-fiche-sans-proprietaire).
            ->action(__('offer::offer.list.view'), link: '/offers/'.$record->getKey())
            // Son calendrier : occupation, demandes, jours bloqués (décision 2026-11-19-contrat-calendrier-offre).
            // Plus de « Demandes reçues » : les compteurs du bas de la carte et la cloche de la barre y mènent déjà
            // (décision 2026-12-02-menu-carte-sans-demandes-recues).
            // Ouvert sur le premier jour d'une demande en attente ; sinon aujourd'hui (décision
            // 2026-12-03-calendrier-prochain-jour-a-traiter).
            ->action(__('offer::booking.calendar.button'), link: $this->calendarLink($record));
        // Publier un brouillon, repasser en brouillon un logement publié sans demande en cours (décision
        // 2026-11-23-publier-depublier-menu) ; jamais pour une offre archivée.
        if ($this->user?->can('publish', $record)) {
            $item->action(__('offer::offer.list.publish'), submission: Submission::toRoute(
                'api.v1.offers.publish', SuccessAction::BACK, __('offer::offer.list.published'), parameters: ['offer' => $record->getKey()],
            ));
        } elseif ($this->user?->can('unpublish', $record)) {
            $item->action(__('offer::offer.list.unpublish'), submission: Submission::toRoute(
                'api.v1.offers.unpublish', SuccessAction::BACK, __('offer::offer.list.unpublished'), parameters: ['offer' => $record->getKey()],
            ));
        }
        // Prolonger, publiée, dans ses derniers jours, finie ou sans dates ; un abonnement en attente de paiement, un
        // compteur vers sa notification (décisions 2026-12-03-prolonger-offre et 2026-12-03-abonnements).
        ExtendAction::apply($item, $record, $this->user instanceof User ? $this->user : null, (bool) $this->user?->can('extend', $record));
        // « Retirer » revient dans le menu de la carte : plus dans la barre du bas de la fiche (décision
        // 2026-12-04-barre-fiche-sans-proprietaire).
        if ($this->user?->can('delete', $record)) {
            $item->delete(__('offer::offer.list.remove'), __('offer::offer.list.confirm'), Submission::toRoute(
                'api.v1.offers.destroy', SuccessAction::BACK, __('offer::offer.list.removed'), destructive: true, parameters: ['offer' => $record->getKey()],
            ));
        }

        // Ses demandes en attente : un compteur (décision 2026-11-19-contrat-reservations-logements-profil).
        $pending = (int) ($record->pending_bookings_count ?? 0);

        // Il ouvre les notifications, filtrées sur les demandes de logement réellement en attente de ce logement
        // (décision 2026-11-20-compteur-vers-notifications), par-dessus les onglets, avec un retour vers la carte
        // (`/notifications/filtered`, décision 2026-11-21-notifications-avec-retour).
        if ($pending > 0) {
            $item->counter(
                trans_choice('offer::booking.profile.pending_count', $pending, ['count' => $pending]),
                'notifications',
                ['type' => OfferNotificationFilter::BOOKING, 'status' => BookingStatusEnum::PENDING->value, 'offer' => (string) $record->getKey()],
                link: '/notifications/filtered',
                // Une pastille orange, comme « En attente » (décision 2026-11-21-pastille-demandes-en-attente), en bas de la
                // carte avec les notifications non lues : le statut reste sur la photo (décision
                // 2026-12-02-demandes-en-bas-de-carte).
                tone: BookingStatusEnum::PENDING->tone(),
                atBottom: true,
            );
        }

        // Ses notifications non lues : un second compteur, demandes de ce logement, non lues, sans filtre de statut
        // (décision 2026-11-21-compteur-non-lues-sans-statut).
        $unread = (int) ($record->unread_notifications_count ?? 0);
        if ($unread > 0) {
            $item->counter(
                trans_choice('offer::booking.profile.unread_count', $unread, ['count' => $unread]),
                'notifications',
                ['type' => OfferNotificationFilter::BOOKING, 'offer' => (string) $record->getKey(), 'unread' => 'yes'],
                link: '/notifications/filtered',
            );
        }

        return $item;
    }

    private function calendarLink(Offer $record): string
    {
        $link = '/offers/'.$record->getKey().'/calendar';
        if ((int) ($record->pending_bookings_count ?? 0) === 0) {
            return $link;
        }

        $day = app(OfferCalendar::class)->nextDayToHandle($record);
        if ($day === null) {
            return $link;
        }

        return $link.'?day='.$day;
    }

    /**
     * Sa pastille, selon sa période d'affichage une fois publiée (décision 2026-12-03-mes-offres-periode-affichage) :
     * dans sa période, en vert, « Publiée jusqu'au 30 juin 2027 » et le compte à rebours des derniers jours, calculés par
     * le trait `HasDisplayPeriod` (décisions 2026-12-03-offre-publiee-jusqu-au et 2026-12-03-statut-compte-a-rebours),
     * « Publiée » sans date de fin ; pas encore commencée, en gris, « Publiée à partir du 10 déc. 2026 » ; terminée, en
     * gris, « Expirée le 2 déc. 2026 » ; sans l'une de ses dates, en gris, « Pas affichée » (décision
     * 2026-12-03-periode-a-la-publication). Les autres statuts, leur libellé et leur couleur.
     *
     * @return array{label: string, tone: string}
     */
    private function statusTag(Offer $record, string $locale): array
    {
        if ($record->status !== OfferStatusEnum::PUBLISHED) {
            return ['label' => $record->status->label(), 'tone' => $record->status->tone()];
        }
        if (! $record->hasDisplayPeriod()) {
            return ['label' => (string) __('offer::offer.list.not_shown', [], $locale), 'tone' => 'neutral'];
        }
        if (! $record->isDisplayStarted()) {
            return ['label' => (string) __('offer::offer.list.published_from', ['date' => $record->starts_at->copy()->locale($locale)->isoFormat('ll')], $locale), 'tone' => 'neutral'];
        }
        if (! $record->isInDisplayPeriod()) {
            return ['label' => (string) __('offer::offer.list.expired_on', ['date' => $record->expires_at->copy()->locale($locale)->isoFormat('ll')], $locale), 'tone' => 'neutral'];
        }

        return ['label' => $record->displayUntilLabel($locale) ?? $record->status->label(), 'tone' => $record->status->tone()];
    }
}
