<?php

namespace Modules\Offer\Providers;

use App\Models\Setting;
use Bza\Form\Support\ContainsSearch;
use Bza\Form\Support\FormRegistry;
use Bza\Form\Support\ListingRegistry;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Contracts\EmptiesAccount;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Support\ProfileMenuLinks;
use Modules\Auth\Support\ProfileSubMenus;
use Modules\Conversation\Lists\ConversationListing;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Console\CompleteBookingsCommand;
use Modules\Offer\Console\ExpireBookingsCommand;
use Modules\Offer\Console\InviteReviewsCommand;
use Modules\Offer\Console\PurgeDeletedOffersCommand;
use Modules\Offer\Console\RefreshReviewSummariesCommand;
use Modules\Offer\Console\RemindAnswersCommand;
use Modules\Offer\Console\RemindBookingsCommand;
use Modules\Offer\Console\RemindReviewsCommand;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Domains\RentalDomain;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Filament\PackOffersRelationManager;
use Modules\Offer\Forms\BookingAcceptForm;
use Modules\Offer\Forms\BookingAnswerForm;
use Modules\Offer\Forms\BookingCancelForm;
use Modules\Offer\Forms\BookingContestForm;
use Modules\Offer\Forms\BookingEditForm;
use Modules\Offer\Forms\BookingInviteReviewForm;
use Modules\Offer\Forms\BookingMessageForm;
use Modules\Offer\Forms\BookingNoStayForm;
use Modules\Offer\Forms\BookingRefuseForm;
use Modules\Offer\Forms\BookingReviewGuestForm;
use Modules\Offer\Forms\GuestReviewDeleteForm;
use Modules\Offer\Forms\OfferBlockDayForm;
use Modules\Offer\Forms\OfferBookingForm;
use Modules\Offer\Forms\OfferDeleteForm;
use Modules\Offer\Forms\OfferForm;
use Modules\Offer\Forms\OfferMessageForm;
use Modules\Offer\Forms\OfferReportForm;
use Modules\Offer\Forms\OfferReviewForm;
use Modules\Offer\Forms\PackRemoveOfferForm;
use Modules\Offer\Forms\ReviewDeleteForm;
use Modules\Offer\Forms\ReviewReadForm;
use Modules\Offer\Forms\ReviewReplyDeleteForm;
use Modules\Offer\Forms\ReviewReplyForm;
use Modules\Offer\Forms\ReviewReportForm;
use Modules\Offer\Forms\ReviewShowForm;
use Modules\Offer\Forms\WishlistCreateForm;
use Modules\Offer\Forms\WishlistDeleteForm;
use Modules\Offer\Forms\WishlistForm;
use Modules\Offer\Lists\BookingFilters;
use Modules\Offer\Lists\BookingListing;
use Modules\Offer\Lists\MemberAdvertiserReviewListing;
use Modules\Offer\Lists\MemberClientReviewListing;
use Modules\Offer\Lists\MemberOffersListing;
use Modules\Offer\Lists\MyOfferConversationListing;
use Modules\Offer\Lists\MyPackListing;
use Modules\Offer\Lists\MyReviewsListing;
use Modules\Offer\Lists\OfferBrowseListing;
use Modules\Offer\Lists\OfferListing;
use Modules\Offer\Lists\OfferPackListing;
use Modules\Offer\Lists\OfferReviewListing;
use Modules\Offer\Lists\OfferSpaceBookingListing;
use Modules\Offer\Lists\OfferSpaceConversationListing;
use Modules\Offer\Lists\OfferSpacePricingListing;
use Modules\Offer\Lists\OfferSpaceReviewListing;
use Modules\Offer\Lists\ReceivedBookingListing;
use Modules\Offer\Lists\WishlistListing;
use Modules\Offer\Lists\WishlistOffersListing;
use Modules\Offer\Lists\WishlistPickerListing;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferCategory;
use Modules\Offer\Models\OfferQuestion;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;
use Modules\Offer\Models\Wishlist;
use Modules\Offer\Policies\BookingPolicy;
use Modules\Offer\Policies\OfferCategoryPolicy;
use Modules\Offer\Policies\OfferPolicy;
use Modules\Offer\Policies\OfferReviewPolicy;
use Modules\Offer\Policies\WishlistPolicy;
use Modules\Offer\Services\OfferAccountEmptier;
use Modules\Offer\Services\OfferModerationService;
use Modules\Offer\Support\BookingCache;
use Modules\Offer\Support\BookingSpaceMenu;
use Modules\Offer\Support\MemberVisibility;
use Modules\Offer\Support\OfferSpaceMenu;
use Modules\Offer\Support\PackSpaceMenu;
use Modules\Offer\Support\ReviewReport;
use Modules\Offer\Support\ReviewsToGive;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource;
use Modules\Subscription\Forms\PackChooseForm;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Support\SubscribableTypes;
use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Module Offer (décision 2026-11-18-offres-et-domaines) : domaines connus, et ce
 * que le domaine actif expose à l'app (formulaire, liste, lien du menu). Un
 * domaine inconnu dans `config('offer.domain')` arrête le démarrage.
 */
class OfferServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Offer';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'offer';

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    public array $singletons = [DomainRegistry::class => DomainRegistry::class, BookingCache::class => BookingCache::class];

    /** @var list<class-string> */
    protected array $commands = [CompleteBookingsCommand::class, ExpireBookingsCommand::class, InviteReviewsCommand::class, RemindReviewsCommand::class, RefreshReviewSummariesCommand::class, RemindBookingsCommand::class, RemindAnswersCommand::class, PurgeDeletedOffersCommand::class];

    public function boot(): void
    {
        parent::boot();

        // Ce que ce module efface d'un compte qu'on vide (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        $this->app->tag(OfferAccountEmptier::class, EmptiesAccount::TAG);

        $domains = $this->app->make(DomainRegistry::class);
        $domains->register(RentalDomain::class);
        // Un domaine inconnu est une erreur claire, dès le démarrage.
        $domains->active();

        Gate::policy(Offer::class, OfferPolicy::class);
        // L'annonce d'un signalement (contrat 2026-12-21-signaler-une-annonce) : déclarée ici, le module Auth ne connaît
        // pas les annonces.
        // Les mesures d'un signalement sur les annonces et les réservations (contrat 2026-12-21-mesures-d-un-signalement).
        $this->app->bind(MemberModeration::class, OfferModerationService::class);
        MemberReport::resolveRelationUsing('offer', fn (MemberReport $report): BelongsTo => $report->belongsTo(Offer::class, 'offer_id'));
        // L'avis ou la réponse d'un signalement, même retiré ou supprimé, et son séjour (contrat 2027-01-01-signaler-un-avis).
        Relation::morphMap(ReviewReport::MODELS);
        MemberReport::resolveRelationUsing('review', fn (MemberReport $report): MorphTo => $report->morphTo('review', 'review_type', 'review_id')->withRemoved()->withTrashed());
        MemberReport::resolveRelationUsing('booking', fn (MemberReport $report): BelongsTo => $report->belongsTo(Booking::class, 'booking_id'));
        // Le séjour d'un avis retiré (contrat 2026-12-25-moderation-et-delai-des-avis).
        MemberMeasure::resolveRelationUsing('booking', fn (MemberMeasure $measure): BelongsTo => $measure->belongsTo(Booking::class, 'booking_id'));
        MemberMeasure::resolveRelationUsing('offer', fn (MemberMeasure $measure): BelongsTo => $measure->belongsTo(Offer::class, 'offer_id')->withoutGlobalScopes()->withTrashed());
        // Un autre délai pour les avis change lesquels sont publics : les notes suivent, en file.
        Setting::updated(function (Setting $setting): void {
            if ($setting->wasChanged('review_edit_days')) {
                Artisan::queue(RefreshReviewSummariesCommand::class, ['--all' => true]);
            }
        });
        Gate::policy(OfferCategory::class, OfferCategoryPolicy::class);
        Gate::policy(OfferReview::class, OfferReviewPolicy::class);
        Gate::policy(GuestReview::class, OfferReviewPolicy::class);
        Gate::policy(OfferReviewReply::class, OfferReviewPolicy::class);
        Gate::policy(Booking::class, BookingPolicy::class);
        Gate::policy(Wishlist::class, WishlistPolicy::class);
        // La page d'un membre : un compte connecté que sa « Visibilité du profil » admet, sinon 404 (décisions
        // 2026-11-19-page-membre et 2026-11-27-confidentialite) ; la règle a son domicile ici, la route porte sa garde
        // (décision 2026-11-24-partenaires-policy-routes).
        Gate::define('viewMember', fn (User $viewer, User $member): Response => MemberVisibility::allows($viewer, $member)
            ? Response::allow()
            : Response::denyAsNotFound());

        // Formulaire et liste servis à l'app : indisponibles (404) sans domaine choisi.
        $this->app->make(FormRegistry::class)->register(OfferForm::class);
        $this->app->make(FormRegistry::class)->register(OfferDeleteForm::class);
        $this->app->make(FormRegistry::class)->register(OfferBlockDayForm::class);
        $this->app->make(FormRegistry::class)->register(PackRemoveOfferForm::class);
        // Une offre se prolonge par un abonnement (décision 2026-12-04-formules-abonnement).
        $this->app->make(SubscribableTypes::class)->register('offer', Offer::class, 'api.v1.offers.extend', 'offer');
        // Sa mise en avant, par packs, chacun sur sa colonne, après le type `offer` qui reste celui d'une offre (contrat
        // 2026-12-18-mise-en-avant-par-packs).
        $this->app->make(SubscribableTypes::class)->register(Offer::FEATURED, Offer::class, 'api.v1.offers.promote', 'offer', column: 'featured_pack_id', parameters: ['type' => Offer::FEATURED]);
        $this->app->make(SubscribableTypes::class)->register(Offer::BOOSTED, Offer::class, 'api.v1.offers.promote', 'offer', column: 'boosted_pack_id', parameters: ['type' => Offer::BOOSTED]);
        // Leurs types courts dans les conversations (décision 2026-12-16-types-des-conversations).
        Conversation::subjectType('booking', Booking::class);
        // L'onglet « Annonces » de la fiche d'un pack au back-office (contrat 2026-12-22-page-packs-back-office).
        SubscriptionPackResource::addContents(PackOffersRelationManager::class);
        Conversation::subjectType('offer_question', OfferQuestion::class);
        Conversation::subjectType('offer', Offer::class);
        // Son avis sur une offre, ouvert depuis la fiche (décision 2026-11-19-contrat-avis-offres).
        $this->app->make(FormRegistry::class)->register(OfferReviewForm::class);
        // L'avis lu en entier, en panneau (décision 2026-12-10-avis-panneau).
        $this->app->make(FormRegistry::class)->register(ReviewShowForm::class);
        $this->app->make(FormRegistry::class)->register(ReviewReadForm::class);
        $this->app->make(FormRegistry::class)->register(ReviewReplyForm::class);
        $this->app->make(FormRegistry::class)->register(ReviewReplyDeleteForm::class);
        $this->app->make(FormRegistry::class)->register(ReviewDeleteForm::class);
        $this->app->make(FormRegistry::class)->register(GuestReviewDeleteForm::class);
        // Écrire à l'éditeur d'une offre, ou lui répondre (décision 2026-11-26-messages-editeur).
        $this->app->make(FormRegistry::class)->register(OfferMessageForm::class);
        // « Signaler l'annonce » (contrat 2026-12-21-signaler-une-annonce).
        $this->app->make(FormRegistry::class)->register(OfferReportForm::class);
        $this->app->make(FormRegistry::class)->register(ReviewReportForm::class);
        // Les prix par période d'une offre meublée (décision 2026-12-11-prix-par-periode).
        $this->app->make(ListingRegistry::class)->register(OfferListing::class);
        // La vitrine de l'accueil, ouverte sans connexion (décision 2026-11-18-accueil-offres-du-pays).
        $this->app->make(ListingRegistry::class)->register(OfferBrowseListing::class);
        // « Mes favoris » : ses listes de favoris, les offres d'une liste, et renommer une liste (décision
        // 2026-11-27-listes-de-favoris).
        $this->app->make(ListingRegistry::class)->register(WishlistListing::class);
        // « Avis » et « Avis clients » (décision 2026-12-10-avis-filtre-en-haut).
        $this->app->make(ListingRegistry::class)->register(MyReviewsListing::class);
        $this->app->make(ListingRegistry::class)->register(WishlistOffersListing::class);
        $this->app->make(ListingRegistry::class)->register(MemberOffersListing::class);
        // Les avis sur un membre, par type, ouverts par ses notes (décision 2026-12-19-profil-notes-vers-les-avis).
        $this->app->make(ListingRegistry::class)->register(MemberClientReviewListing::class);
        $this->app->make(ListingRegistry::class)->register(MemberAdvertiserReviewListing::class);
        $this->app->make(FormRegistry::class)->register(WishlistForm::class);
        $this->app->make(FormRegistry::class)->register(WishlistDeleteForm::class);
        // « Enregistrer dans une liste », le panneau du cœur vide, et « Créer une liste » (décision
        // 2026-12-01-panneau-favoris-servi).
        $this->app->make(ListingRegistry::class)->register(WishlistPickerListing::class);
        $this->app->make(FormRegistry::class)->register(WishlistCreateForm::class);
        // Réservations et visites (décision 2026-11-19-contrat-reservations) : la demande depuis
        // la fiche, la réponse du propriétaire, et les deux listes du profil.
        $this->app->make(FormRegistry::class)->register(OfferBookingForm::class);
        // Modifier sa demande en attente (décision 2026-11-21-modifier-reservation).
        $this->app->make(FormRegistry::class)->register(BookingEditForm::class);
        $this->app->make(FormRegistry::class)->register(BookingCancelForm::class);
        // Un séjour qui n'a pas eu lieu (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
        $this->app->make(FormRegistry::class)->register(BookingNoStayForm::class);
        $this->app->make(FormRegistry::class)->register(BookingContestForm::class);
        $this->app->make(FormRegistry::class)->register(BookingAnswerForm::class);
        $this->app->make(FormRegistry::class)->register(BookingRefuseForm::class);
        $this->app->make(FormRegistry::class)->register(BookingAcceptForm::class);
        $this->app->make(FormRegistry::class)->register(BookingInviteReviewForm::class);
        $this->app->make(FormRegistry::class)->register(BookingReviewGuestForm::class);
        // Écrire dans le fil d'une demande (décision 2026-12-04-messages-demande).
        $this->app->make(FormRegistry::class)->register(BookingMessageForm::class);
        $this->app->make(ListingRegistry::class)->register(BookingListing::class);
        $this->app->make(ListingRegistry::class)->register(ReceivedBookingListing::class);
        // Tous les avis d'une offre, avec la recherche (décision 2026-11-25-liste-avis-generique).
        $this->app->make(ListingRegistry::class)->register(OfferReviewListing::class);

        // Une icône devant chaque lien (décision 2026-11-27-menu-profil-icones-sous-menus).
        // Le menu du profil en groupes (décision 2026-11-19-contrat-reservations-logements-profil) :
        // « Voyageur » (ses réservations, ses favoris), puis « Hôte » (ses logements). Les demandes
        // reçues ne sont plus un lien du menu : elles s'ouvrent depuis chaque logement.
        // La page d'une offre, un sous-menu du profil, ouverte par sa carte de « Mes offres » (décision 2026-12-05-page-offre).
        $this->app->make(ProfileSubMenus::class)->add(OfferSpaceMenu::PREFIX, fn (User $user, string $rest): ?array => app(OfferSpaceMenu::class)->resolve($user, $rest));
        // La page d'un pack, comme celle d'une offre (« page pack faire une page comme page d'une offre »).
        $this->app->make(ProfileSubMenus::class)->add(PackSpaceMenu::PREFIX, fn (User $user, string $rest): ?array => app(PackSpaceMenu::class)->resolve($user, $rest));
        // La page d'une demande (décision 2026-12-07-page-demande).
        $this->app->make(ProfileSubMenus::class)->add(BookingSpaceMenu::PREFIX, fn (User $user, string $rest): ?array => app(BookingSpaceMenu::class)->resolve($user, $rest));

        // « Messages » d'une offre : les conversations de ses demandes et de ses échanges (chantier 2026-12-08-conversations),
        // « Concerne » fixé sur les offres (décision 2026-12-12-messages-d-une-offre-liste-messages).
        ConversationListing::filterUsing('offer', fn ($query, string $offer) => Offer::aboutOffer($query, $offer), about: 'offers');
        // La recherche de « Messages » trouve le titre de l'offre d'une demande, d'un échange ou d'un abonnement (décision
        // 2026-12-09-recherche-messages).
        ConversationListing::searchUsing('offers', function ($query, string $term): void {
            $offers = Offer::query()->withTrashed()->select('offers.id')->where(fn ($title) => ContainsSearch::orWhere($title, ['offers.title'], $term));
            $query->orWhere(fn ($booking) => $booking->where('conversations.subject_type', Conversation::typeOf(Booking::class))->whereIn('conversations.subject_id', Booking::query()->select('bookings.id')->where(fn ($title) => ContainsSearch::orWhere($title, ['bookings.offer_title'], $term))))
                ->orWhere(fn ($exchange) => $exchange->where('conversations.subject_type', Conversation::typeOf(OfferQuestion::class))->whereIn('conversations.subject_id', OfferQuestion::query()->select('offer_questions.id')->whereIn('offer_id', $offers)))
                ->orWhere(fn ($offer) => $offer->where('conversations.subject_type', Conversation::typeOf(Offer::class))->whereIn('conversations.subject_id', $offers));
        });

        // « Concerne : Offres » dans « Messages », et ses sujets (décision 2026-12-09-filtre-messages-offres-partenaires).
        $topic = fn (string $topic, string $class) => fn ($query) => $query->where('conversations.topic', $topic)->where('conversations.subject_type', Conversation::typeOf($class));
        ConversationListing::about(
            'offers',
            fn (): string => (string) __('conversation::list.abouts.offers'),
            // Les abonnements d'offres sont ceux de leurs packs (contrat 2026-12-14-acheter-un-pack), de publication et de mise
            // en avant (contrat 2026-12-18-mise-en-avant-par-packs) ; pas ceux des packs de partenaires (décision
            // 2026-12-16-pack-partenaire).
            fn ($query) => $query->where(fn ($about) => $about->whereIn('conversations.subject_type', [Conversation::typeOf(Booking::class), Conversation::typeOf(OfferQuestion::class), Conversation::typeOf(Offer::class)])
                ->orWhere(fn ($pack) => $pack->where('conversations.subject_type', Conversation::typeOf(SubscriptionPack::class))->whereIn('conversations.subject_id', SubscriptionPack::query()->select('id')->whereIn('type', ['offer', ...Offer::PROMOTION_TYPES])))
                // Le fil d'une annonce désactivée ou supprimée par l'équipe, même effacée depuis (contrats
                // 2026-12-21-mesures-d-un-signalement et 2026-12-24-annonce-supprimee-ou-restauree-par-l-equipe).
                ->orWhere(fn ($measure) => $measure->where('conversations.subject_type', Conversation::typeOf(MemberMeasure::class))->whereIn('conversations.subject_id', MemberMeasure::query()->select('id')->where(fn ($about) => $about->whereNotNull('offer_id')->orWhereIn('kind', [MemberMeasure::OFFER_DEACTIVATED, MemberMeasure::OFFER_DELETED]))))),
            [
                Conversation::TOPIC_BOOKING => [
                    'label' => fn (): string => (string) __('conversation::list.topics.booking'),
                    'apply' => $topic(Conversation::TOPIC_BOOKING, Booking::class),
                    // Le statut de la demande, tel qu'affiché (« Expirée », « Terminée » compris), décision
                    // 2026-12-09-filtre-messages-statuts.
                    'status' => [
                        'options' => fn (): array => BookingStatusEnum::options(),
                        'apply' => function ($query, array $statuses): void {
                            $bookings = Booking::query()->select('bookings.id');
                            BookingFilters::applyStatuses($bookings, ['status' => $statuses]);
                            $query->whereIn('conversations.subject_id', $bookings);
                        },
                    ],
                ],
                'offer_subscription' => [
                    'label' => fn (): string => (string) __('conversation::list.topics.offer_subscription'),
                    // Celui d'un pack (contrat 2026-12-14-acheter-un-pack).
                    'apply' => fn ($query) => $topic(Conversation::TOPIC_SUBSCRIPTION, SubscriptionPack::class)($query)->whereIn('conversations.subject_id', SubscriptionPack::query()->select('id')->whereIn('type', ['offer', ...Offer::PROMOTION_TYPES])),
                    // Le statut de son dernier abonnement.
                    'status' => [
                        'options' => fn (): array => SubscriptionStatusEnum::options(),
                        'apply' => fn ($query, array $statuses) => $query->whereIn('conversations.subject_id', UserSubscription::packsWhoseLatestIs($statuses)),
                    ],
                ],
                // « Question » après « Abonnement » (décision 2026-12-12-sujets-des-messages).
                Conversation::TOPIC_QUESTION => ['label' => fn (): string => (string) __('conversation::list.topics.question'), 'apply' => $topic(Conversation::TOPIC_QUESTION, OfferQuestion::class)],
                // Ce que l'équipe a décidé d'une annonce : désactivée, supprimée, un avertissement (décision
                // 2026-12-25-filtre-messages-equipe) ; aussi dans « Équipe Stay », avec les autres.
                'offer_measure' => ['label' => fn (): string => (string) __('auth::measure.about', ['app' => (string) config('app.name')]), 'apply' => $topic(MemberMeasure::TOPIC, MemberMeasure::class)],
            ],
        );
        // « Messages » de la barre de « Mes offres » : les conversations de toutes ses offres (décision
        // 2026-12-09-contrat-sans-notifications).
        $this->app->make(ListingRegistry::class)->register(MyOfferConversationListing::class);
        // Les listes de la page d'une offre, sous leurs noms à elles (décision 2026-12-12-listes-de-la-page-offre).
        $this->app->make(ListingRegistry::class)->register(OfferSpaceBookingListing::class);
        $this->app->make(ListingRegistry::class)->register(OfferSpaceConversationListing::class);
        $this->app->make(ListingRegistry::class)->register(OfferSpaceReviewListing::class);
        $this->app->make(ListingRegistry::class)->register(OfferSpacePricingListing::class);
        // « Mes packs » et les offres d'un pack (décision 2026-12-14-mes-packs).
        $this->app->make(ListingRegistry::class)->register(MyPackListing::class);
        $this->app->make(ListingRegistry::class)->register(OfferPackListing::class);

        $links = $this->app->make(ProfileMenuLinks::class);
        $links->addGroup('traveler', fn (): string => __('offer::offer.profile_groups.traveler'), 20);
        $links->addGroup('host', fn (): string => __('offer::offer.profile_groups.host'), 30);
        $links->addList(
            'bookings',
            fn (): string => __('offer::booking.list.mine'),
            fn (): ?string => BookingListing::isAvailable() ? BookingListing::name() : null,
            group: 'traveler',
            icon: ['ios' => 'calendar', 'android' => 'event'],
        );
        // « Mes avis » du client : toujours là, ouvert sur « À donner » s'il y en a, sinon sur « Donnés » ; « 2 avis à
        // donner » dessous et un point sur l'onglet de l'espace tant qu'un avis est dû (contrat 2026-12-10-mes-avis,
        // décision 2026-12-10-avis-par-role).
        $links->addList(
            'reviews',
            fn (): string => __('offer::review.mine.title'),
            fn (): ?string => MyReviewsListing::isAvailable() ? MyReviewsListing::name() : null,
            group: 'traveler',
            // La même icône que « Avis » de l'annonceur (décision 2026-12-10-avis-meme-icone).
            icon: ['ios' => 'star.bubble', 'android' => 'reviews'],
            description: fn (User $user): ?string => self::toReviewLine(count(app(ReviewsToGive::class)->asMember($user))),
            // Ouvert sur « Avis en attente » s'il y en a, sinon sur « Vos avis ».
            filter: fn (User $user): array => [
                MyReviewsListing::ROLE => MyReviewsListing::CLIENT,
                MyReviewsListing::VIEW => app(ReviewsToGive::class)->asMember($user) !== [] ? MyReviewsListing::PENDING : MyReviewsListing::GIVEN,
            ],
            attention: fn (User $user): int => count(app(ReviewsToGive::class)->asMember($user)),
        );
        $links->addList(
            'favorites',
            fn (): string => __('offer::offer.favorites.title'),
            fn (): ?string => WishlistListing::isAvailable() ? WishlistListing::name() : null,
            group: 'traveler',
            icon: ['ios' => 'heart', 'android' => 'favorite'],
        );
        // « Mes logements » (libellé du domaine).
        $links->addList(
            'offers',
            fn (): string => $domains->require()->mineLabel(),
            fn (): ?string => OfferListing::isAvailable() ? OfferListing::name() : null,
            group: 'host',
            icon: ['ios' => 'building.2', 'android' => 'apartment'],
        );
        // « Mes packs », sous « Mes offres », toujours : on y prend un pack (son bouton du bas, « Prendre un pack ») (contrat 2026-12-14-acheter-un-pack) ; dessous,
        // comme « Réservations reçues », « 1 en attente · 2 en cours ».
        $links->addList(
            'my_packs',
            fn (): string => __('subscription::subscription.pack.mine'),
            fn (): ?string => OfferListing::isAvailable() ? MyPackListing::name() : null,
            group: 'host',
            icon: ['ios' => 'square.stack.3d.up', 'android' => 'layers'],
            // Le nombre de ses packs, « 2 packs », « Aucun pack » (« lien mes packs deuxième ligne affiche le nombre de
            // packs », décision 2026-12-16-mes-packs-sans-pack-ouvre-les-packs).
            description: function (User $user): string {
                $count = MyPackListing::packCount($user);

                return trans_choice('subscription::subscription.pack.count', $count, ['count' => $count]);
            },
            // Aucun pack encore : « Les packs » directement, dans un panneau, comme « Voir les packs ».
            opens: fn (User $user): ?array => MyPackListing::hasAny($user) ? null : ['form' => PackChooseForm::name(), 'opens_in' => 'sheet'],
        );
        // « Demandes reçues » : toutes les demandes reçues sur ses offres, après « Mes logements », s'il en a reçu ; ses
        // demandes en attente en deuxième ligne (décision 2026-12-08-mon-espace-demandes-recues).
        $received = fn (User $user) => Booking::query()->where('host_id', $user->getKey());
        $links->addList(
            'received_bookings',
            fn (): string => __('offer::booking.profile.received_link'),
            fn (): ?string => ReceivedBookingListing::isAvailable() ? ReceivedBookingListing::name() : null,
            available: fn (User $user): bool => $received($user)->exists(),
            group: 'host',
            icon: ['ios' => 'calendar.badge.clock', 'android' => 'event_available'],
            // « 2 en attente · 1 en cours », comme sous « Réservations » de la page d'une offre (décision
            // 2026-12-12-en-attente-en-cours).
            description: function (User $user) use ($received): ?string {
                $pending = $received($user)->awaitingAnswer()->count();
                $ongoing = $received($user)->ongoing()->count();
                $line = implode(' · ', array_filter([
                    $pending === 0 ? null : trans_choice('offer::offer.list.pending_short', $pending, ['count' => $pending]),
                    $ongoing === 0 ? null : trans_choice('offer::offer.list.ongoing_short', $ongoing, ['count' => $ongoing]),
                ]));

                return $line === '' ? null : $line;
            },
            // Toutes ses offres : l'app oublie l'offre gardée depuis « Réservations » de la page d'une offre, qui ouvre la
            // même liste (décision 2026-12-08-demandes-recues-sans-filtre-garde). Sans filtre de statut (décision
            // 2026-12-10-repondre-sous-a-la-place).
            filter: ['offer' => ''],
        );
        // « Avis clients » de l'annonceur, dès une demande reçue : ses notes des membres à donner et données, les avis reçus
        // sur ses offres ; ouvert sur « À donner » s'il y en a, sinon sur « Reçus » (décision 2026-12-10-avis-par-role).
        $links->addList(
            'advertiser_reviews',
            fn (): string => __('offer::review.mine.advertiser_title'),
            fn (): ?string => MyReviewsListing::isAvailable() ? MyReviewsListing::name() : null,
            available: fn (User $user): bool => $received($user)->exists(),
            group: 'host',
            icon: ['ios' => 'star.bubble', 'android' => 'reviews'],
            description: fn (User $user): ?string => self::toReviewLine(count(app(ReviewsToGive::class)->asOwner($user))),
            // Ouvert sur « Avis en attente » s'il y en a, sinon sur « Avis annonceurs ».
            filter: fn (User $user): array => [
                MyReviewsListing::ROLE => MyReviewsListing::ADVERTISER,
                MyReviewsListing::VIEW => app(ReviewsToGive::class)->asOwner($user) !== [] ? MyReviewsListing::PENDING : MyReviewsListing::RECEIVED,
            ],
            attention: fn (User $user): int => count(app(ReviewsToGive::class)->asOwner($user)),
        );
    }

    /** « 2 avis à donner », ou rien. */
    private static function toReviewLine(int $count): ?string
    {
        return $count === 0 ? null : trans_choice('offer::guest_review.to_review', $count, ['count' => $count]);
    }
}
