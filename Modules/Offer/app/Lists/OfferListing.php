<?php

namespace Modules\Offer\Lists;

use App\Support\MediaUrl;
use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Forms\IdentityForm;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Support\CurrentCountry;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Enums\WishlistKindEnum;
use Modules\Offer\Forms\OfferForm;
use Modules\Offer\Lists\Concerns\FiltersOffers;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferQuestion;
use Modules\Offer\Models\WishlistItem;
use Modules\Offer\Support\OfferSpaceMenu;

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
     * La barre du bas de l'espace propriétaire (décision 2026-12-02-barre-mes-offres) : « Mes offres », cette liste, son
     * calendrier, et « Messages », les conversations de ses offres (décision 2026-12-09-contrat-sans-notifications).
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
            // « Messages » : les conversations de ses offres, un point dès une non lue (décision
            // 2026-12-09-contrat-sans-notifications ; remplace l'onglet cloche des notifications).
            [
                'key' => 'messages',
                'label' => __('conversation::list.title'),
                'icon' => ['ios' => 'bubble.left.and.bubble.right', 'android' => 'forum'],
                'list' => MyOfferConversationListing::name(),
                // Sans filtre servi : l'app garderait sinon le sien à chaque changement d'onglet, effaçant les filtres choisis ;
                // « Concerne » est fixé par la liste elle-même.
                'filter' => [],
                'dot' => $this->hasUnreadOnMyOffers(),
            ],
        ];
    }

    /** A-t-il une conversation de ses offres pas encore lue ? */
    private function hasUnreadOnMyOffers(): bool
    {
        if (! $this->user instanceof User) {
            return false;
        }
        $query = Conversation::query()
            ->join('conversation_participants as reader', 'reader.conversation_id', '=', 'conversations.id')
            ->where('reader.user_id', $this->user->getKey())
            ->where('reader.unread_count', '>', 0);
        Offer::aboutOffersOf($query, $this->user->getKey());

        return $query->exists();
    }

    /**
     * « Ajouter » dans le menu ⋮ de la barre du haut, plus en bouton en bas (décision 2026-12-02-mes-offres-ajouter-en-menu) :
     * le formulaire en page entière, comme avant (il est long, à étapes). Pas proposé à qui ne peut pas créer, ni au-delà
     * d'une offre quand le domaine l'impose ; pas encore identifié, l'identification. « Tarifs » n'y est plus : il est dans
     * « Espace annonceur » du profil (décision 2026-12-14-tarifs-espace-annonceur).
     */
    public function headerActionsFor(array $filters): array
    {
        // Plus dans le menu ⋮ : le « + » de la barre (« faire pareil pour mes annonces », décision
        // 2026-12-19-mes-packs-icone-plus).
        return [];
    }

    /**
     * « + » dans la barre du haut, comme « Mes packs » (décision 2026-12-19-mes-packs-icone-plus) : l'annonce en page, pas
     * en modale (décision 2026-12-19-routes-forms-et-pages) ; pas encore identifié, l'identification, dans sa modale.
     */
    public function barActionFor(array $filters): ?array
    {
        $form = $this->addForm();
        if ($form === null) {
            return null;
        }
        $adds = $form['form'] === OfferForm::name();

        return [
            'key' => 'add',
            'label' => $adds ? app(DomainRegistry::class)->require()->addLabel() : (string) $form['label'],
            'icon' => ['ios' => 'plus', 'android' => 'add'],
            'form' => ['form' => $form['form'], 'record' => ''],
            ...($adds ? ['opens_in' => 'page'] : []),
        ];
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
                // « Désactivée par l'équipe » seulement s'il en a une (contrat 2026-12-21-mesures-d-un-signalement).
                ->options($this->mine()->where('status', OfferStatusEnum::DEACTIVATED)->exists() ? OfferStatusEnum::options() : OfferStatusEnum::memberOptions()),
            // Les logements qui ont au moins une demande dans ce statut : en attente, acceptée, refusée, annulée, expirée
            // (décision 2026-11-22-logements-filtre-statut-demande).
            Field::chips('booking_status')
                ->label(__('offer::booking.profile.filter_booking_status'))
                ->options(collect(self::BOOKING_STATUSES)->mapWithKeys(fn (BookingStatusEnum $status): array => [$status->value => $status->label()])->all()),
            // Sa mise en avant en cours, « À la une » ou « En vedette dans la région », l'une ou l'autre (contrat
            // 2026-12-18-mise-en-avant-par-packs).
            Field::chips(self::PROMOTION)
                ->label(__('offer::offer.list.filter_promotion'))
                ->options(collect(Offer::PROMOTION_TYPES)->mapWithKeys(fn (string $type): array => [$type => (string) __('subscription::subscription.promotion.'.$type.'.label')])->all()),
            // Des filtres de la Recherche, seulement ceux qui organisent le travail d'un propriétaire : la région, le type
            // de bien et le type de location (décision 2026-12-02-mes-offres-filtres).
            ...array_values(array_filter(
                $this->offerFilters($this->mine(), withIdentified: false),
                fn (Field $field): bool => in_array($field->name, self::SEARCH_FILTERS_KEPT, true),
            )),
        ];
    }

    /** Le filtre de sa mise en avant en cours (contrat 2026-12-18-mise-en-avant-par-packs). */
    public const PROMOTION = 'promotion';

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
        // À la une, en vedette dans sa région, ou l'une ou l'autre : son pack de ce type court.
        $promotions = array_values(array_intersect(Offer::PROMOTION_TYPES, array_map('strval', (array) ($filters[self::PROMOTION] ?? []))));
        if ($promotions !== []) {
            $query->where(function (Builder $any) use ($promotions): void {
                foreach ($promotions as $type) {
                    $any->orWhere(fn (Builder $one) => $type === Offer::FEATURED ? $one->featured() : $one->boosted());
                }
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
            // Ses réservations en cours : acceptées, dont les dates couvrent aujourd'hui (décision 2026-12-12-en-attente-en-cours).
            ->withCount(['bookings as ongoing_bookings_count' => fn (Builder $bookings) => $bookings->ongoing()])
            // Ses messages non lus sur ce logement, dans les conversations de ses demandes, de ses questions et de son
            // abonnement, comme « Messages » de sa page (décisions 2026-12-09-conversation-par-pages-et-mes-offres et
            // 2026-12-12-message-non-lu) : le second compteur.
            ->addSelect(['unread_messages_count' => Conversation::query()
                ->selectRaw('coalesce(sum(reader.unread_count), 0)')
                ->join('conversation_participants as reader', 'reader.conversation_id', '=', 'conversations.id')
                ->where('reader.user_id', (int) $this->user?->getAuthIdentifier())
                ->where(fn (Builder $about) => $about
                    ->where(fn (Builder $bookings) => $bookings->where('conversations.topic', Conversation::TOPIC_BOOKING)
                        ->where('conversations.subject_type', Conversation::typeOf(Booking::class))
                        ->whereIn('conversations.subject_id', Booking::query()->select('bookings.id')->whereColumn('bookings.offer_id', 'offers.id')))
                    ->orWhere(fn (Builder $messages) => $messages->where('conversations.topic', Conversation::TOPIC_QUESTION)
                        ->where('conversations.subject_type', Conversation::typeOf(OfferQuestion::class))
                        ->whereIn('conversations.subject_id', OfferQuestion::query()->select('offer_questions.id')->whereColumn('offer_questions.offer_id', 'offers.id')))
                    ->orWhere(fn (Builder $subscription) => $subscription->where('conversations.topic', Conversation::TOPIC_SUBSCRIPTION)
                        ->where('conversations.subject_type', Conversation::typeOf(Offer::class))
                        ->whereColumn('conversations.subject_id', 'offers.id')))])
            // Les membres qui l'ont gardée dans une liste nommée, chacun une fois (décision 2026-12-02-mes-offres-avis-favoris).
            ->addSelect(['saved_count' => WishlistItem::query()
                ->join('wishlists', 'wishlists.id', '=', 'wishlist_items.wishlist_id')
                ->where('wishlists.kind', WishlistKindEnum::CUSTOM->value)
                ->whereColumn('wishlist_items.offer_id', 'offers.id')
                ->selectRaw('count(distinct wishlists.user_id)')])
            ->orderBy('id');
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
        return $this->card($record);
    }

    /**
     * Sa carte ; `$displayTag` faux : sans sa pastille d'affichage (« Pas affichée », « Affichée jusqu'au … »), comme dans
     * un pack, dont la page dit déjà l'affichage (décision 2026-12-14-page-pack-liste).
     */
    public function card(Offer $record, bool $displayTag = true, bool $bookingCounters = true, bool $stats = true): ListItem
    {
        // « 60 000 FCFA / jour » : le prix et son unité, selon le domaine.
        $price = app(DomainRegistry::class)->require()->formattedPrice($record, app()->getLocale());

        $locale = $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();

        // Le titre saisi en tête ; dessous, la ligne du type (« Location meublée · Studio · Douala ») (décisions
        // 2026-11-21-cartes-titre-saisi-ligne-type et 2026-12-12-mes-offres-titre-saisi-en-tete).
        $domain = app(DomainRegistry::class)->require();
        [$title, $line] = OfferCardTitle::of($record, $locale);

        // Sa période d'affichage est dans la pastille, plus dans la ligne (décisions 2026-12-03-offre-publiee-jusqu-au et
        // 2026-12-03-mes-offres-periode-affichage).
        // Deux pastilles : son statut sur la photo, et publiée, son affichage (décision 2026-12-05-deux-pastilles).
        ['label' => $status, 'tone' => $tone] = $record->statusTag();

        // En gras, « Publiée · 80 000 FCFA / mois » (décision 2026-11-19-item-titre-saisi-details).
        // La note, tant qu'elle est publiée.
        $item = ListItem::make($record->getKey(), $title, $line)
            ->image(MediaUrl::onRequestHost($record->photoUrl('list')))
            // Le statut en pastille de couleur (décision 2026-11-19-statut-carte-logement), sur la photo à la
            // place du cœur : le propriétaire ne met pas son logement en favori (décision 2026-11-21-statut-a-la-place-du-coeur).
            ->tag($status, $tone, onImage: true)
            // En haut à gauche de la photo, le haut à droite au rond vert des non lus ; plus de menu ⋮, ses actions sont sur
            // la page de l'offre (décision 2026-12-12-mes-offres-non-lus-en-rond).
            ->tagLeft()
            ->highlight(implode(' · ', array_filter([...$domain->itemDetails($record), $price])))
            // Son adresse, sous le titre saisi, sans le pays : la liste est celle du pays courant (décisions
            // 2026-12-02-mes-offres-adresse-vues et 2026-12-02-mes-offres-avis-favoris).
            ->detail($record->addressLine())
            // Toucher la carte ouvre sa page, comme celle d'un partenaire (décision 2026-12-05-page-offre) : « Informations »,
            // « Calendrier », « Abonnement », « Statistiques », et dans son menu ⋮ « Voir la page publique », « Publier » ou
            // « Dépublier », « Supprimer ». La carte n'a plus de menu.
            ->link(OfferSpaceMenu::link($record));
        // Désactivée par l'équipe : la carte mène au fil de la mesure, pour comprendre ou contester (contrat
        // 2026-12-21-mesures-d-un-signalement).
        $measure = $record->isDeactivated()
            ? MemberMeasure::query()->where('offer_id', $record->getKey())->where('kind', MemberMeasure::OFFER_DEACTIVATED)->latest('id')->first()
            : null;
        if ($measure !== null) {
            $item->link($measure->conversationFor()->appLink());
        }
        // La ligne de la note, des vues et des favoris ; pas dans « Offres du pack » (« enlever aussi la ligne des favoris,
        // vues, ... »).
        if ($stats) {
            $item
                // La note et le nombre d'avis après une seule étoile, « ★ 4,8 (12) », comme les autres pastilles (décisions
                // 2026-12-02-mes-offres-avis-favoris et 2026-12-04-note-une-etoile).
                ->rating($record->showsReviews() ? $record->reviews_avg_rating : null, (int) $record->reviews_count, showCount: true, singleStar: true)
                // Ses vues, pour le propriétaire seul : un œil et le nombre (décisions 2026-11-25-compteurs-offres et
                // 2026-11-25-vues-oeil). À droite des étoiles, sur leur ligne (décision 2026-12-02-mes-offres-adresse-vues).
                ->views((int) $record->views_count, trans_choice('offer::offer.list.views', (int) $record->views_count, ['count' => (int) $record->views_count], $locale), besideRating: true)
                // Combien de membres l'ont gardée dans une liste, à côté des vues (décision 2026-12-02-mes-offres-avis-favoris).
                ->saves((int) $record->saved_count, trans_choice('offer::offer.list.saves', (int) $record->saved_count, ['count' => (int) $record->saved_count], $locale), besideRating: true);
        }
        if ($displayTag && $record->isPublishedForDisplay()) {
            $item->secondTag(...$record->displayTag($locale));
        }
        // Ses réservations en attente, puis en cours, en pastilles en bas de la carte : « 2 en attente », « 1 en cours » ;
        // chacune ouvre ses réservations de la page de l'offre, ainsi filtrées (décisions
        // 2026-11-19-contrat-reservations-logements-profil et 2026-12-12-en-attente-en-cours).
        // Sans elles dans « Offres du pack » (« pack offres cards enlever les pastilles à la dernière ligne »).
        $pending = $bookingCounters ? (int) ($record->pending_bookings_count ?? 0) : 0;
        if ($pending > 0) {
            $item->counter(
                trans_choice('offer::offer.list.pending_short', $pending, ['count' => $pending]),
                // La liste de la page de l'offre, pas celle du profil : leurs filtres restent à part (décision
                // 2026-12-12-listes-de-la-page-offre).
                OfferSpaceBookingListing::name(),
                ['offer' => (string) $record->getKey(), 'status' => [BookingStatusEnum::PENDING->value]],
                // Orange, comme « En attente » (décision 2026-11-21-pastille-demandes-en-attente), en bas de la carte : le
                // statut reste sur la photo (décision 2026-12-02-demandes-en-bas-de-carte).
                tone: BookingStatusEnum::PENDING->tone(),
                atBottom: true,
            );
        }
        $ongoing = $bookingCounters ? (int) ($record->ongoing_bookings_count ?? 0) : 0;
        if ($ongoing > 0) {
            $item->counter(
                trans_choice('offer::offer.list.ongoing_short', $ongoing, ['count' => $ongoing]),
                OfferSpaceBookingListing::name(),
                ['offer' => (string) $record->getKey(), 'period' => 'today', 'status' => [BookingStatusEnum::ACCEPTED->value]],
                // Vert, comme « Acceptée ».
                tone: BookingStatusEnum::ACCEPTED->tone(),
                atBottom: true,
            );
        }

        // Ses messages non lus : le rond vert, en haut à droite de la photo, comme les autres cartes (décision
        // 2026-12-12-mes-offres-non-lus-en-rond) ; toucher la carte ouvre sa page, où « Messages » les liste.
        $item->unreadCount((int) ($record->unread_messages_count ?? 0));

        return $item;
    }
}
