<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use LogicException;
use Modules\Auth\Enums\GenderEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Auth\Models\UserAddress;
use Modules\Auth\Services\UserAddressService;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Location\Models\Country;
use Modules\Location\Models\Region;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Domains\RentalDomain;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Enums\RentalTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferQuestion;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\Wishlist;
use Modules\Offer\Services\BookingService;
use Modules\Offer\Services\OfferPhotoService;
use Modules\Offer\Services\WishlistService;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Services\SubscriptionService;

/**
 * Données de démonstration, en développement seulement : un membre camerounais
 * et 20 logements à son nom (domaine `rental`), chacun avec deux photos dessinées
 * (`DemoPhoto`), et trois visiteurs qui laissent des avis (décision
 * 2026-11-19-contrat-avis-offres), qui lui envoient aussi des demandes : séjours
 * dans les logements meublés, visites des autres, à chaque étape (`BOOKINGS`). Rejouable : rien n'est recréé si le membre a déjà ses offres ;
 * seules les photos manquantes sont ajoutées. Les visiteurs ont aussi des logements publiés (`OTHER_OFFERS`,
 * `VISITOR_OFFERS`) : chaque type de bien et de location existe hors du compte de démonstration. Jamais appelé par
 * `DatabaseSeeder`.
 *
 *     ddev artisan db:seed --class='Database\Seeders\DemoSeeder'
 *
 * Compte de démonstration : demo-membre@example.test, mot de passe « password » ;
 * visiteurs : demo-visiteur-1@example.test à -3, même mot de passe. Chacun a un
 * téléphone de démonstration, non vérifié (`PHONES`).
 */
class DemoSeeder extends Seeder
{
    public const EMAIL = 'demo-membre@example.test';

    /**
     * Téléphones de démonstration (Cameroun) : le membre, puis les visiteurs 1 à 3.
     * Jamais vérifiés, pour qu'aucun SMS ne parte vers eux.
     */
    public const PHONES = ['+237670000001', '+237670000002', '+237670000003', '+237670000004'];

    /** Mot de passe de démonstration, comme celui des factories. */
    private const PASSWORD = 'password';

    /** Les messages sur une offre du membre : [visiteur, indice de l'offre publiée, [[du visiteur ?, texte]…]]. */
    private const OFFER_MESSAGES = [
        [1, 0, [[true, 'Bonjour, le logement est-il disponible en janvier ?'], [false, 'Bonjour, oui, à partir du 5 janvier.'], [true, 'Parfait, je fais ma demande ce soir.']]],
        [2, 1, [[true, 'Bonsoir, les charges sont-elles comprises dans le prix ?']]],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new LogicException('Données de démonstration refusées en production.');
        }

        $cameroon = Country::query()->where('code', 'CM')->firstOrFail();

        $member = User::query()->firstOrNew(['email' => self::EMAIL]);
        $member->fill([
            'name' => 'demo.membre',
            'first_name' => 'Awa',
            'last_name' => 'Ngono',
            'gender' => GenderEnum::FEMALE,
            'country_id' => $cameroon->getKey(),
            // Un téléphone de démonstration, non vérifié : aucun SMS ne part vers lui.
            'phone' => self::PHONES[0],
            'phone_country_id' => $cameroon->getKey(),
            'locale' => 'fr',
        ]);
        // Identifiée : ses offres sont visibles des autres (décision 2026-11-29-offres-des-membres-identifies).
        $member->forceFill([
            'password' => self::PASSWORD,
            'email_verified_at' => $member->email_verified_at ?? now(),
            'identified_at' => $member->identified_at ?? now(),
        ])->save();
        $member->syncRoles([Role::findOrCreate(RoleEnum::MEMBER->value, 'web')]);

        if (Offer::query()->where('user_id', $member->getKey())->count() < 20) {
            $this->offers($member, $cameroon);
        }
        $this->memberSales($member, $cameroon);

        $this->photos($member);
        $this->reviews($member, $cameroon);
        $this->residences($member, $cameroon);
        $this->otherOffer($cameroon);
        $this->visitorOffers($cameroon);
        $this->featuredAndFavorites($member);
        $this->amenities($member);
        $this->hours($member);
        $this->contacts($member);
        $this->bathrooms($member);
        $this->bathrooms(User::query()->where('email', 'demo-visiteur-1@example.test')->firstOrFail());
        $this->contacts(User::query()->where('email', 'demo-visiteur-1@example.test')->firstOrFail());
        foreach (array_keys(self::VISITOR_OFFERS) as $number) {
            $owner = User::query()->where('email', 'demo-visiteur-'.$number.'@example.test')->firstOrFail();
            $this->bathrooms($owner);
            $this->contacts($owner);
        }
        $this->displayPeriods($member);
        $this->bookings($member);
        $this->offerMessages($member);
        $this->completedForReview($member);
        $this->reviewInvitations($member);
        $this->answerDeadlines();
    }

    /**
     * Les demandes de démonstration sont envoyées à des dates passées : leur échéance de réponse (fixée à l'envoi) serait
     * déjà dépassée et elles expireraient toutes. Les demandes en attente reçoivent une échéance à venir, échelonnée de 6
     * à 45 heures, pour montrer « Répondre sous … » (décision 2026-12-10-delai-de-reponse). Rejouable.
     */
    private function answerDeadlines(): void
    {
        Booking::query()
            ->where('status', BookingStatusEnum::PENDING)
            ->whereNotNull('answer_due_at')
            ->where('answer_due_at', '<=', now())
            ->whereRaw(Booking::EXPIRES_AFTER.' >= ?', [today()->toDateString()])
            ->orderBy('id')
            ->get()
            ->each(fn (Booking $booking, int $index) => $booking->forceFill(['answer_due_at' => now()->addHours(6 + ($index * 7) % 40), 'answer_reminded_at' => null])->save());
    }

    /**
     * Des messages de visiteurs sur les offres du membre, hors demande (chantier 2026-12-08-conversations, étape 8) :
     * l'onglet « Messages » et le lien « Messages » d'une offre ne sont pas vides. Le membre répond au premier, pas au
     * second (une non lue chez lui). Sans alerte (ni e-mail ni SMS). Rejouable.
     */
    private function offerMessages(User $member): void
    {
        $offers = Offer::query()->where('user_id', $member->getKey())->where('status', OfferStatusEnum::PUBLISHED)->orderBy('id')->get()->values();
        if ($offers->count() < 2 || OfferQuestion::query()->whereIn('offer_id', $offers->modelKeys())->exists()) {
            return;
        }

        $messageService = app(MessageService::class);
        $clock = now()->subDays(2)->setTime(14, 0);
        try {
            foreach (self::OFFER_MESSAGES as [$visitor, $offerIndex, $lines]) {
                $author = User::query()->where('email', 'demo-visiteur-'.$visitor.'@example.test')->firstOrFail();
                $exchange = OfferQuestion::query()->create(['offer_id' => $offers->get($offerIndex)->getKey(), 'user_id' => $author->getKey()]);
                $conversation = app(ConversationService::class)->for($exchange, Conversation::TOPIC_QUESTION);
                foreach ($lines as [$fromVisitor, $text]) {
                    $clock = $clock->copy()->addMinutes(43);
                    Carbon::setTestNow($clock);
                    $messageService->send($conversation, $fromVisitor ? $author : $member, $text, [$fromVisitor ? $member : $author], alert: false);
                }
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    /** Le nom du pack de démonstration de chaque propriétaire. */
    public const PACK_NAME = 'Démo';

    /**
     * Les offres publiées de démonstration ne s'affichent que dans un pack (décision
     * 2026-12-15-offre-affichee-seulement-dans-un-pack) : chaque propriétaire de démonstration a un pack « Démo », en cours
     * pour un mois, sur la formule de 20 offres du pays, où entrent ses offres publiées qui ne sont dans aucun pack. Les
     * offres déjà dans un de ses packs n'en bougent pas. Rejouable : arrivé à son terme, il repart d'aujourd'hui (une démo
     * qui vieillit reste utilisable, décision 2026-12-08-bouton-avis-selon-le-droit).
     */
    private function displayPeriods(User $member): void
    {
        $owners = User::query()->where('email', $member->email)->orWhere('email', 'like', 'demo-visiteur-%@example.test')->get();
        foreach ($owners as $owner) {
            $offers = Offer::query()->where('user_id', $owner->getKey())->where('status', OfferStatusEnum::PUBLISHED)->whereNull('subscription_pack_id')->get();
            $pack = SubscriptionPack::query()->where('user_id', $owner->getKey())->where('type', 'offer')->where('name', self::PACK_NAME)->first();
            if ($offers->isEmpty() && $pack === null) {
                continue;
            }
            $pack ??= $this->demoPack($owner, $offers->first()?->country_id);
            if ($pack === null) {
                continue;
            }
            $restarts = $pack->expires_at === null || $pack->expires_at->lt(today());
            if ($restarts) {
                $pack->forceFill(['starts_at' => today(), 'expires_at' => today()->addMonthNoOverflow()->subDay()])->save();
                $pack->syncMembers();
            }
            if ($restarts || $pack->subscriptions()->doesntExist()) {
                $this->purchase($pack, $pack->subscription);
            }
            $pack->forceFill(['max_items' => max((int) $pack->max_items, $pack->usedPlaces() + $offers->count())])->save();
            $offers->each(fn (Offer $offer) => $offer->joinPack($pack));
        }
    }

    /** Son pack « Démo », sur la formule de 20 offres de son pays ; sans formule, aucun. */
    private function demoPack(User $owner, ?int $countryId): ?SubscriptionPack
    {
        $plan = Subscription::query()->where('type', 'offer')->where('country_id', $countryId)->where('max_items', 20)->orderBy('id')->first();
        if ($plan === null) {
            return null;
        }

        return SubscriptionPack::query()->create([
            'type' => 'offer',
            'user_id' => $owner->getKey(),
            'country_id' => $countryId,
            'name' => self::PACK_NAME,
            'subscription_id' => $plan->getKey(),
            'max_items' => 20,
        ]);
    }

    /**
     * L'abonnement validé de `$pack`, comme un vrai pack : son paiement et son fil, aux dates du pack, déjà lus, sans prévenir
     * personne (décision 2026-12-23-demo-packs-avec-abonnement). Sans formule dans le pays : gratuit, un mois.
     */
    private function purchase(SubscriptionPack $pack, ?Subscription $plan): void
    {
        $owner = $pack->user;
        if ($owner === null || $pack->starts_at === null) {
            return;
        }
        $service = app(SubscriptionService::class);
        $at = $pack->starts_at->copy()->setTime(9, 0);
        Carbon::setTestNow($at->isFuture() ? now() : $at);
        try {
            $subscription = UserSubscription::query()->create([
                'user_id' => $owner->getKey(),
                'subscription_id' => $plan?->getKey(),
                'subscription_pack_id' => $pack->getKey(),
                'months' => $plan === null ? 1 : $plan->months,
                'reference' => UserSubscription::newReference($pack->country?->code, $pack::class),
                'status' => SubscriptionStatusEnum::VALIDATED,
                'amount' => $plan === null ? 0 : $plan->price,
                'currency' => $pack->country?->currency,
                'starts_at' => $pack->starts_at,
                'expires_at' => $pack->expires_at,
                'processed_by' => SubscriptionService::team((int) $pack->country_id)?->getKey(),
                'processed_at' => now(),
            ]);
            $service->replay($subscription);
            $conversation = $pack->conversation(Conversation::TOPIC_SUBSCRIPTION);
            if ($conversation !== null) {
                app(MessageService::class)->markRead($conversation, $owner);
                app(MessageService::class)->markReadByTeam($conversation);
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * Un séjour terminé du membre chez un visiteur, sans son avis (décision 2026-12-02-demo-sejour-termine) :
     * demandé et accepté il y a dix jours, du jour -8 au jour -5 ; « Laisser un avis » sur sa carte de « Mes
     * réservations » et sur la page de la demande. Rejouable : rien s'il existe déjà.
     */
    private function completedForReview(User $member): void
    {
        // Une offre meublée d'un visiteur, que le membre n'a pas notée.
        $offer = Offer::query()->where('user_id', '!=', $member->getKey())->where('title->fr', 'Maison meublée à Bastos')->firstOrFail();
        // Sans son avis, même donné en essayant la démo : il est à nouveau invité (décision 2026-12-07-demo-avis-et-notes).
        // Un par un, pour que l'offre mette sa note à jour.
        $offer->reviews()->where('offer_reviews.user_id', $member->getKey())->get()->each->delete();
        $checkIn = today()->subDays(8);
        $checkOut = today()->subDays(5);
        if (Booking::query()->where('offer_id', $offer->getKey())->where('user_id', $member->getKey())->whereDate('check_in', $checkIn->toDateString())->exists()) {
            return;
        }

        $bookingService = app(BookingService::class);
        $queue = config('queue.default');
        config(['queue.default' => 'sync']);
        try {
            Carbon::setTestNow(now()->subDays(10)->setTime(10, 0));
            $booking = $bookingService->request($member, $offer, [
                'check_in' => $checkIn->toDateString(), 'check_out' => $checkOut->toDateString(), 'guests' => 2,
                'message' => 'Un court séjour pour un mariage en famille.',
            ]);
            Carbon::setTestNow(now()->addHours(3));
            $bookingService->answer($booking->refresh(), true);
        } finally {
            Carbon::setTestNow();
            config(['queue.default' => $queue]);
        }
    }

    /**
     * Les avis et les notes autour de séjours terminés, pour le membre comme voyageur et comme propriétaire (décision
     * 2026-12-07-demo-avis-et-notes) :
     * - son séjour à Bastos (`completedForReview()`) : il est invité à donner son avis, le visiteur à le noter ;
     * - un séjour plus ancien chez un autre visiteur : noté 4,8 par le visiteur, et son avis donné ;
     * - chez lui, un séjour récent du troisième visiteur : invité à le noter (« Avis » de la page de l'offre), le
     *   visiteur à donner son avis ;
     * - chez lui, un séjour plus ancien du deuxième visiteur : noté 4,5 par le membre.
     * Rejouable : un séjour qui existe déjà n'est pas recréé.
     */
    private function reviewInvitations(User $member): void
    {
        $visitor = fn (int $number): User => User::query()->where('email', 'demo-visiteur-'.$number.'@example.test')->firstOrFail();
        $furnished = fn (int|string $owner, array $except = []) => Offer::query()->where('user_id', $owner)->where('status', OfferStatusEnum::PUBLISHED)
            ->where('details->rental_type', RentalTypeEnum::FURNISHED->value)->whereNotIn('title->fr', $except)->orderBy('id')->first();

        // Comme voyageur : le séjour à Bastos, ses deux invitations.
        $bastos = Booking::query()->where('user_id', $member->getKey())->whereHas('offer', fn ($offer) => $offer->where('title->fr', 'Maison meublée à Bastos'))->where('type', 'stay')->first();
        if ($bastos !== null) {
            $this->invite($bastos);
        }
        // Comme voyageur : un séjour plus ancien, noté par le visiteur, et son avis donné.
        $older = $furnished($visitor(1)->getKey(), ['Maison meublée à Bastos']);
        if ($older !== null) {
            $stay = $this->pastStay($member, $older, 60, 57, 'Trois nuits pour un rendez-vous à Douala.');
            if ($stay !== null) {
                $stay->guestReview()->firstOrCreate([], ['user_id' => $older->user_id, 'rating' => 4.8, 'comment' => 'Très respectueuse des lieux, à recevoir de nouveau.']);
                OfferReview::query()->firstOrCreate(['booking_id' => $stay->getKey()], ['user_id' => $member->getKey(), 'rating' => 5, 'comment' => 'Accueil parfait, logement impeccable.']);
            }
        }

        // Comme propriétaire.
        $mine = $furnished($member->getKey());
        if ($mine === null) {
            return;
        }
        $recent = $this->pastStay($visitor(3), $mine, 6, 3, 'Un week-end en famille.');
        if ($recent !== null) {
            $this->invite($recent);
        }
        $rated = $this->pastStay($visitor(2), $mine, 40, 36, 'Quatre nuits pour le travail.');
        $rated?->guestReview()->firstOrCreate([], ['user_id' => $member->getKey(), 'rating' => 4.5, 'comment' => 'Ponctuel et soigneux.']);
    }

    /**
     * Un séjour terminé de `$guest` sur `$offer`, du jour -`$from` au jour -`$to`, demandé et accepté avant ; `null` s'il
     * existe déjà (rejouable).
     */
    private function pastStay(User $guest, Offer $offer, int $from, int $to, string $message): ?Booking
    {
        // Les dates d'abord : l'horloge recule ensuite au jour de la demande.
        $checkIn = today()->subDays($from);
        $checkOut = today()->subDays($to);
        if (Booking::query()->where('offer_id', $offer->getKey())->where('user_id', $guest->getKey())->whereDate('check_in', $checkIn->toDateString())->exists()) {
            return null;
        }

        $bookingService = app(BookingService::class);
        $queue = config('queue.default');
        config(['queue.default' => 'sync']);
        try {
            Carbon::setTestNow(now()->subDays($from + 3)->setTime(10, 0));
            $booking = $bookingService->request($guest, $offer, [
                'check_in' => $checkIn->toDateString(), 'check_out' => $checkOut->toDateString(), 'guests' => 2, 'message' => $message,
            ]);
            Carbon::setTestNow(now()->addHours(2));
            $bookingService->answer($booking->refresh(), true);
        } finally {
            Carbon::setTestNow();
            config(['queue.default' => $queue]);
        }

        $booking->refresh()->forceFill(['status' => BookingStatusEnum::COMPLETED])->save();

        return $booking;
    }

    /**
     * Les deux invitations d'un séjour terminé (décision 2026-12-07-invitations-avis-sejour) : au membre, son avis, s'il
     * ne l'a pas donné ; au propriétaire, sa note, s'il ne l'a pas donnée. Une seule fois.
     */
    private function invite(Booking $booking): void
    {
        $queue = config('queue.default');
        config(['queue.default' => 'sync']);
        try {
            // Des étapes de sa conversation (décision 2026-12-09-contrat-sans-notifications).
            if ($booking->review_invited_at === null && $booking->offerReview === null) {
                app(BookingService::class)->inviteReview($booking);
            }
            if ($booking->guest_review_invited_at === null && $booking->guestReview === null) {
                app(BookingService::class)->inviteGuestReview($booking);
            }
        } finally {
            config(['queue.default' => $queue]);
        }
        $booking->forceFill(['status' => BookingStatusEnum::COMPLETED, 'review_invited_at' => $booking->review_invited_at ?? now(), 'guest_review_invited_at' => $booking->guest_review_invited_at ?? now()])->save();
    }

    /**
     * Deux logements en vedette pour 30 jours, et les listes de favoris du premier visiteur
     * (décisions 2026-11-19-contrat-vedette-favoris et 2026-11-27-listes-de-favoris). Rejouable.
     */
    private function featuredAndFavorites(User $member): void
    {
        $offers = Offer::query()->where('user_id', $member->getKey())->where('status', OfferStatusEnum::PUBLISHED)->orderBy('id')->get()->values();

        // Chacune son pack « À la une », en cours pour 30 jours, comme l'abonnement d'un partenaire (décision
        // 2026-12-18-mise-en-avant-comme-abonnement-partenaire).
        foreach ([2, 9] as $index) {
            $offer = $offers->get($index);
            if ($offer === null || $offer->featured_pack_id !== null) {
                continue;
            }
            $plan = Subscription::query()->where('type', Offer::FEATURED)->where('country_id', $offer->country_id)->where('active', true)->where('months', 1)->orderBy('id')->first();
            $pack = SubscriptionPack::query()->create([
                'type' => Offer::FEATURED,
                'user_id' => $member->getKey(),
                'country_id' => $offer->country_id,
                'subscription_id' => $plan?->getKey(),
                'max_items' => 1,
                'starts_at' => today(),
                'expires_at' => today()->addDays(30),
            ]);
            $offer->joinPack($pack);
            $this->purchase($pack, $plan);
        }

        // Ses listes de favoris (décision 2026-11-27-listes-de-favoris) : trois offres dans « Favoris », une dans
        // « Vacances », et quatre fiches ouvertes dans « Récemment consultés ».
        $visitor = User::query()->where('email', 'demo-visiteur-1@example.test')->first();
        if ($visitor === null) {
            return;
        }
        $wishlistService = app(WishlistService::class);
        foreach ([0, 4, 10] as $index) {
            $offer = $offers->get($index);
            if ($offer instanceof Offer) {
                $wishlistService->add($visitor, $offer);
            }
        }
        $holidays = Wishlist::query()->ownedBy($visitor->getKey())->custom()->where('name', 'Vacances')->first();
        $offer = $offers->get(6);
        if ($offer instanceof Offer) {
            $wishlistService->add($visitor, $offer, $holidays?->getKey(), $holidays === null ? 'Vacances' : null);
        }
        foreach ([1, 3, 5, 7] as $index) {
            $offer = $offers->get($index);
            if ($offer instanceof Offer) {
                $wishlistService->recordView($visitor, $offer);
            }
        }
    }

    /**
     * Trois visiteurs et leurs avis sur les logements publiés ; certains logements
     * restent sans avis. Rejouable : un avis par visiteur et par logement.
     */
    private function reviews(User $member, Country $cameroon): void
    {
        $offers = Offer::query()->where('user_id', $member->getKey())->where('status', OfferStatusEnum::PUBLISHED)->orderBy('id')->get()->values();

        foreach (self::REVIEWERS as $number => [$firstName, $lastName]) {
            $reviewer = User::query()->firstOrNew(['email' => 'demo-visiteur-'.($number + 1).'@example.test']);
            $reviewer->fill([
                'name' => 'demo.visiteur'.($number + 1),
                'first_name' => $firstName,
                'last_name' => $lastName,
                'gender' => GenderEnum::MALE,
                // Sa présentation, lue sur sa page (décision 2026-12-07-page-membre-identifie-pays).
                'description' => self::VISITOR_DESCRIPTIONS[$number] ?? null,
                'country_id' => $cameroon->getKey(),
                'phone' => self::PHONES[$number + 1],
                'phone_country_id' => $cameroon->getKey(),
                'locale' => 'fr',
            ]);
            $reviewer->forceFill(['password' => self::PASSWORD, 'email_verified_at' => $reviewer->email_verified_at ?? now()])->save();
            $reviewer->syncRoles([Role::findOrCreate(RoleEnum::MEMBER->value, 'web')]);

            foreach (self::REVIEWS[$number] as [$offerIndex, $rating, $comment]) {
                $offer = $offers->get($offerIndex);

                if ($offer instanceof Offer) {
                    // Un avis tient à son séjour (décision 2026-12-08-avis-offre-par-sejour) : un séjour terminé, posé
                    // sans notification, une semaine différente par visiteur.
                    $stay = $this->reviewedStay($reviewer, $offer, 120 + 10 * $number);
                    OfferReview::query()->updateOrCreate(
                        ['booking_id' => $stay->getKey()],
                        ['user_id' => $reviewer->getKey(), 'rating' => $rating, 'comment' => $comment],
                    );
                }
            }
        }
    }

    /**
     * Le séjour terminé que note un avis de démonstration (décision 2026-12-08-avis-offre-par-sejour) : trois nuits il y a
     * `$daysAgo` jours, sans fil ni notification. Rejouable : le même séjour s'il existe.
     */
    private function reviewedStay(User $guest, Offer $offer, int $daysAgo): Booking
    {
        return Booking::query()->firstOrCreate(
            ['offer_id' => $offer->getKey(), 'user_id' => $guest->getKey(), 'type' => BookingTypeEnum::STAY, 'check_in' => today()->subDays($daysAgo)->toDateString()],
            ['check_out' => today()->subDays($daysAgo - 3)->toDateString(), 'guests' => 2, 'status' => BookingStatusEnum::COMPLETED, 'answered_at' => now()->subDays($daysAgo + 2), 'show_address' => $offer->show_address],
        );
    }

    /**
     * Les demandes des visiteurs au membre, passées par `BookingService` pour que
     * chaque étape soit notifiée et forme le suivi de sa demande (décision
     * 2026-11-20-suivi-demande). Les étapes sont datées des jours passés, dans l'ordre,
     * et notifiées tout de suite (file synchrone). Rejouable : rien si le membre a déjà
     * des demandes.
     */
    private function bookings(User $member): void
    {
        $offers = Offer::query()->where('user_id', $member->getKey())->where('status', OfferStatusEnum::PUBLISHED)->orderBy('id')->get()->values();
        // Sans compter les séjours terminés des avis de démonstration (`reviewedStay`).
        if (Booking::query()->whereIn('offer_id', $offers->modelKeys())->where('status', '!=', BookingStatusEnum::COMPLETED)->exists()) {
            return;
        }

        $bookingService = app(BookingService::class);
        $queue = config('queue.default');
        config(['queue.default' => 'sync']);
        $today = today();
        $clock = now()->subDays(6)->setTime(9, 0);
        $tick = function () use (&$clock): void {
            $clock = $clock->copy()->addMinutes(97);
            Carbon::setTestNow($clock);
        };

        try {
            $made = [];
            foreach (self::BOOKINGS as $key => [$visitor, $offerIndex, $from, $to, $guests, $message]) {
                $tick();
                $message = $message === self::LONG_MESSAGE ? mb_substr(str_repeat(self::LONG_MESSAGE, 10), 0, Booking::MESSAGE_MAX_LENGTH) : $message;
                $made[$key] = $bookingService->request(
                    User::query()->where('email', 'demo-visiteur-'.$visitor.'@example.test')->firstOrFail(),
                    $offers->get($offerIndex) ?? throw new LogicException("Logement {$offerIndex} absent."),
                    ['check_in' => $today->copy()->addDays($from)->toDateString(), 'check_out' => $to === null ? null : $today->copy()->addDays($to)->toDateString(), 'guests' => $guests, 'message' => $message],
                );
            }

            foreach (self::ANSWERS as [$key, $answer, $note]) {
                $tick();
                $booking = $made[$key]->refresh();
                match ($answer) {
                    'accept' => $bookingService->answer($booking, true),
                    'refuse' => $bookingService->answer($booking, false, $note),
                    'cancel' => $bookingService->cancel($booking),
                };
            }

            // Le visiteur lit les réponses du propriétaire à ces demandes : deux coches vertes
            // sous elles (décision 2026-11-20-demo-reponses-lues).
            $tick();
            foreach (self::READ_BY_VISITORS as $key) {
                self::readByVisitor($made[$key]);
            }

            // Les demandes du membre lui-même, chez un autre propriétaire, une par type de location (décision
            // 2026-11-24-demo-reservations-du-membre) : « Mes réservations » n'est pas vide.
            foreach (self::MEMBER_BOOKINGS as [$offerIndex, $from, $to, $guests, $message, $answer]) {
                $tick();
                $offer = Offer::query()->where('user_id', '!=', $member->getKey())->where('title->fr', self::OTHER_OFFERS[$offerIndex][0]['fr'])->firstOrFail();
                $booking = $bookingService->request($member, $offer, [
                    'check_in' => $today->copy()->addDays($from)->toDateString(), 'check_out' => $to === null ? null : $today->copy()->addDays($to)->toDateString(), 'guests' => $guests, 'message' => $message,
                ]);
                if ($answer !== null) {
                    $tick();
                    $bookingService->answer($booking->refresh(), $answer === 'accept');
                }
            }

            // Des visites sur le studio meublé du membre, deux le même jour (décision 2026-12-06-contrat-vente) : une meublée
            // reçoit aussi des visites, et plusieurs s'acceptent le même jour.
            foreach (self::FURNISHED_VISITS as [$visitor, $offerIndex, $day, $message]) {
                $tick();
                $bookingService->request(
                    User::query()->where('email', 'demo-visiteur-'.$visitor.'@example.test')->firstOrFail(),
                    $offers->get($offerIndex) ?? throw new LogicException("Logement {$offerIndex} absent."),
                    ['type' => 'visit', 'visit_date' => $today->copy()->addDays($day)->toDateString(), 'message' => $message],
                );
            }
            // Le membre demande à visiter une maison à vendre (décision 2026-12-06-contrat-vente).
            $tick();
            $bookingService->request($member, Offer::query()->where('title->fr', 'Maison à vendre à Bonapriso')->firstOrFail(), [
                'check_in' => $today->copy()->addDays(9)->toDateString(), 'message' => 'Le prix est-il discutable ?',
            ]);

            // D'autres visiteurs demandent les mêmes dates, ou le même jour, que les demandes en attente du membre
            // (décision 2026-11-25-demo-chevauchements-du-membre) : chaque type de location a son chevauchement.
            foreach (self::MEMBER_OVERLAPS as [$visitor, $offerIndex, $from, $to, $guests, $message]) {
                $tick();
                $bookingService->request(
                    User::query()->where('email', 'demo-visiteur-'.$visitor.'@example.test')->firstOrFail(),
                    Offer::query()->where('user_id', '!=', $member->getKey())->where('title->fr', self::OTHER_OFFERS[$offerIndex][0]['fr'])->firstOrFail(),
                    ['check_in' => $today->copy()->addDays($from)->toDateString(), 'check_out' => $to === null ? null : $today->copy()->addDays($to)->toDateString(), 'guests' => $guests, 'message' => $message],
                );
            }
        } finally {
            Carbon::setTestNow();
            config(['queue.default' => $queue]);
        }
    }

    /**
     * Demandes : visiteur (1 à 3), rang du logement publié, arrivée et départ (ou date
     * d'une visite, sa seule date : un départ donné est ignoré, décision 2026-11-22-visite-une-seule-date) en jours
     * depuis aujourd'hui, voyageurs, message.
     * Rangs 1, 4, 9, 10, 14 : meublés (séjours) ; 0, 2 (location), 3 et 12 (colocation) : visites. Chaque type de
     * location a ses demandes qui se chevauchent : des séjours aux dates communes (meublé), des visites le même jour
     * (location, colocation, décision 2026-11-24-demo-chevauchements-par-type). Elles couvrent les
     * cas du texte d'une demande (décision 2026-11-20-texte-demande-location) : une personne
     * et plusieurs. Rejouées par `booking:reset`.
     *
     * @var array<string, array{int, int, int, int|null, int|null, string|null}>
     */
    private const BOOKINGS = [
        // Le message le plus long admis (`Booking::MESSAGE_MAX_LENGTH`) : voir son rendu partout.
        'studio_pending' => [1, 1, 10, 13, 1, self::LONG_MESSAGE],
        // Deux autres demandes en attente sur le même studio, qui chevauchent la première et entre
        // elles (décision 2026-11-21-demo-demandes-chevauchement) : accepter l'une refuse les autres.
        'studio_overlap' => [2, 1, 11, 14, 2, 'Arrivée possible un jour plus tôt si besoin.'],
        'studio_overlap_late' => [3, 1, 12, 16, 1, null],
        'view_accepted' => [2, 4, 5, 9, 2, 'Nous serons deux, arrivée en soirée.'],
        'view_overlap' => [3, 4, 7, 10, 3, 'Séjour en famille, est-ce possible ?'],
        'flat_refused' => [1, 9, 20, 24, 2, null],
        'short_cancelled' => [2, 10, 15, 17, 1, 'Court séjour pour un rendez-vous.'],
        'upscale_cancelled' => [3, 14, 30, 35, 4, 'Vacances en famille.'],
        'visit_pending' => [1, 0, 3, null, null, 'Je peux passer en fin de journée.'],
        // Location : deux autres visites en attente le même jour, sur le même appartement (décision
        // 2026-11-24-demo-chevauchements-par-type) : accepter l'une touche les autres.
        'visit_overlap' => [2, 0, 3, null, null, 'Disponible plutôt le matin.'],
        'visit_overlap_late' => [3, 0, 3, null, null, null],
        'visit_accepted' => [2, 3, 4, 6, null, 'Je cherche une colocation pour la rentrée.'],
        'visit_refused' => [3, 2, 8, null, null, null],
        // Colocation : trois visites en attente le même jour, sur la même chambre (décision
        // 2026-11-24-demo-chevauchements-par-type).
        'shared_visit_pending' => [1, 12, 6, null, null, 'Je suis étudiante, la chambre est-elle encore libre ?'],
        'shared_visit_overlap' => [2, 12, 6, null, null, 'Je peux venir avec un ami qui cherche aussi.'],
        'shared_visit_overlap_late' => [3, 12, 6, null, null, null],
    ];

    /**
     * Les visites du studio meublé du membre (rang 1) : visiteur, rang, jour depuis aujourd'hui, message ; deux le même jour
     * (décision 2026-12-06-contrat-vente).
     *
     * @var list<array{int, int, int, string|null}>
     */
    private const FURNISHED_VISITS = [
        [1, 1, 2, 'Je voudrais voir le studio avant de réserver.'],
        [3, 1, 2, null],
    ];

    /**
     * Les demandes du membre, chez l'autre propriétaire (`OTHER_OFFERS`) : rang de son logement, arrivée et départ (ou
     * date d'une visite) en jours depuis aujourd'hui, voyageurs, message, réponse du propriétaire (`accept`, `refuse`,
     * `null` : en attente). Une par type de location : meublé (séjour accepté), location et colocation (visites en
     * attente).
     *
     * @var list<array{int, int, int|null, int|null, string|null, string|null}>
     */
    private const MEMBER_BOOKINGS = [
        [0, 8, 11, 2, 'Arrivée prévue en fin d’après-midi.', 'accept'],
        [1, 5, null, null, 'Je souhaite visiter avant de signer le bail.', null],
        [2, 7, null, null, null, null],
        // Meublé : un second séjour, en attente, que d'autres demandes chevauchent (`MEMBER_OVERLAPS`).
        [0, 20, 24, 1, 'Un second séjour, pour un déplacement.', null],
    ];

    /**
     * Les demandes d'autres visiteurs qui chevauchent celles du membre, en attente, chez l'autre propriétaire
     * (décision 2026-11-25-demo-chevauchements-du-membre) : visiteur (2 ou 3 : le visiteur 1 est le propriétaire de
     * `OTHER_OFFERS`, il ne réserve pas chez lui), rang du logement (`OTHER_OFFERS`),
     * arrivée et départ (ou date d'une visite) en jours depuis aujourd'hui, voyageurs, message.
     * Meublé : des nuits communes avec le second séjour (20 à 24) ; location : la visite du jour 5 ; colocation : celle
     * du jour 7.
     *
     * @var list<array{int, int, int, int|null, int|null, string|null}>
     */
    private const MEMBER_OVERLAPS = [
        [3, 0, 21, 23, 1, 'Séjour professionnel.'],
        [2, 0, 22, 26, 2, null],
        [3, 1, 5, null, null, 'Je peux passer en début d’après-midi.'],
        [2, 1, 5, null, null, null],
        [2, 2, 7, null, null, 'La chambre est-elle encore libre ?'],
        [3, 2, 7, null, null, null],
    ];

    /**
     * Les logements sans charges, caution ni avance : la maison de la visite refusée et le
     * studio du séjour annulé (décision 2026-11-20-lignes-vides-masquees).
     *
     * @var list<int>
     */
    private const WITHOUT_FEES = [2, 10];

    /**
     * Les demandes dont le visiteur a lu les réponses du propriétaire (décision
     * 2026-11-20-demo-reponses-lues) ; les autres restent non lues (une ou deux coches grises).
     *
     * @var list<string>
     */
    private const READ_BY_VISITORS = ['view_accepted', 'flat_refused', 'visit_accepted'];

    /**
     * Le visiteur de `$booking` a lu sa conversation, maintenant (décision 2026-12-09-contrat-sans-notifications), et
     * s'est connecté.
     */
    public static function readByVisitor(Booking $booking): void
    {
        $visitor = $booking->user()->first();
        $conversation = $booking->conversation(Conversation::TOPIC_BOOKING);
        if ($visitor !== null && $conversation !== null) {
            app(MessageService::class)->markRead($conversation, $visitor);
        }
        $visitor?->forceFill(['last_seen_at' => now()])->saveQuietly();
    }

    /**
     * Les logements d'un autre membre (le premier visiteur) : titre fr et en, description fr et en, prix,
     * détails. Un par type de location (décisions 2026-11-21-demo-logement-autre-membre et
     * 2026-11-21-demo-autre-membre-location-colocation).
     *
     * @var list<array{array{fr: string, en: string}, array{fr: string, en: string}, int, array<string, mixed>}>
     */
    private const OTHER_OFFERS = [
        [
            ['fr' => 'Studio meublé à Bonanjo', 'en' => 'Furnished studio in Bonanjo'],
            ['fr' => 'Logement de démonstration d’un autre membre, au cœur de Bonanjo.', 'en' => 'Demo home of another member, in the heart of Bonanjo.'],
            30000,
            [
                'property_type' => 'studio', 'rental_type' => 'furnished', 'surface' => 28, 'rooms' => 1, 'bedrooms' => 0,
                'deposit' => 60000, 'check_in_from' => '14:00', 'check_out_until' => '11:00',
                'amenities' => ['wifi', 'air_conditioning', 'hot_water'],
            ],
        ],
        [
            ['fr' => 'Appartement deux chambres à Bonanjo', 'en' => 'Two-bedroom flat in Bonanjo'],
            ['fr' => 'Appartement de démonstration d’un autre membre, à louer au mois.', 'en' => 'Demo flat of another member, rented by the month.'],
            180000,
            [
                'property_type' => 'apartment', 'rental_type' => 'long_term', 'surface' => 75, 'rooms' => 4, 'bedrooms' => 2,
                'charges' => 15000, 'deposit_months' => 2, 'advance_months' => 6,
                'amenities' => ['parking', 'hot_water', 'security', 'balcony'],
            ],
        ],
        [
            ['fr' => 'Chambre en colocation à Bonanjo', 'en' => 'Room in a flatshare in Bonanjo'],
            ['fr' => 'Chambre de démonstration d’un autre membre, dans un appartement partagé.', 'en' => 'Demo room of another member, in a shared flat.'],
            60000,
            [
                'property_type' => 'room', 'rental_type' => 'shared', 'surface' => 14, 'rooms' => 1, 'bedrooms' => 1,
                'charges' => 10000, 'deposit_months' => 1, 'advance_months' => 3,
                'amenities' => ['wifi', 'equipped_kitchen', 'washing_machine'],
            ],
        ],
    ];

    /**
     * Les logements des visiteurs 2 et 3, par numéro de visiteur : quartier, ville, puis chaque logement (titre fr et
     * en, prix, détails). Avec ceux du premier visiteur, chaque type de bien et de location existe hors du compte de
     * démonstration (décision 2026-12-01-demo-logements-des-visiteurs).
     *
     * @var array<int, array{string, string, list<array{string, string, int, array<string, mixed>}>}>
     */
    private const VISITOR_OFFERS = [
        2 => ['Bastos', 'Yaoundé', [
            ['Maison quatre chambres à Bastos', 'Four-bedroom house in Bastos', 350000, [
                'property_type' => 'house', 'rental_type' => 'long_term', 'surface' => 180, 'rooms' => 7, 'bedrooms' => 4,
                'charges' => 25000, 'deposit_months' => 2, 'advance_months' => 6, 'amenities' => ['parking', 'security', 'hot_water'],
            ]],
            ['Maison meublée à Bastos', 'Furnished house in Bastos', 90000, [
                'property_type' => 'house', 'rental_type' => 'furnished', 'surface' => 150, 'rooms' => 6, 'bedrooms' => 3,
                'deposit' => 150000, 'check_in_from' => '14:00', 'check_out_until' => '11:00', 'amenities' => ['wifi', 'air_conditioning', 'parking'],
            ]],
            ['Studio à Bastos', 'Studio in Bastos', 80000, [
                'property_type' => 'studio', 'rental_type' => 'long_term', 'surface' => 25, 'rooms' => 1, 'bedrooms' => 0,
                'charges' => 8000, 'deposit_months' => 2, 'advance_months' => 3, 'amenities' => ['hot_water'],
            ]],
            ['Chambre en colocation à Bastos', 'Room in a flatshare in Bastos', 50000, [
                'property_type' => 'room', 'rental_type' => 'shared', 'surface' => 12, 'rooms' => 1, 'bedrooms' => 1,
                'charges' => 8000, 'deposit_months' => 1, 'advance_months' => 3, 'amenities' => ['wifi', 'washing_machine'],
            ]],
            // À vendre à Yaoundé (décision 2026-12-06-demo-ventes-yaounde) : un appartement et un studio, une maison non
            // négociable, un terrain sans titre foncier.
            ['Appartement à vendre à Bastos', 'Flat for sale in Bastos', 55000000, [
                'rental_type' => 'sale', 'property_type' => 'apartment', 'negotiable' => true, 'surface' => 120, 'rooms' => 5, 'bedrooms' => 3,
                'amenities' => ['parking', 'security', 'balcony'],
            ]],
            ['Studio à vendre à Bastos', 'Studio for sale in Bastos', 15000000, [
                'rental_type' => 'sale', 'property_type' => 'studio', 'negotiable' => true, 'surface' => 28, 'rooms' => 1, 'bedrooms' => 0,
                'amenities' => ['hot_water'],
            ]],
            ['Villa à vendre à Bastos', 'Villa for sale in Bastos', 150000000, [
                'rental_type' => 'sale', 'property_type' => 'house', 'negotiable' => false, 'surface' => 350, 'rooms' => 10, 'bedrooms' => 5,
                'amenities' => ['parking', 'security', 'hot_water', 'air_conditioning'],
            ]],
            ['Terrain à vendre à Bastos', 'Land for sale in Bastos', 20000000, [
                'rental_type' => 'sale', 'property_type' => 'land', 'negotiable' => true, 'land_title' => 'no', 'surface' => 500,
                'amenities' => [],
            ]],
        ]],
        3 => ['Bonapriso', 'Douala', [
            ['Appartement meublé à Bonapriso', 'Furnished flat in Bonapriso', 45000, [
                'property_type' => 'apartment', 'rental_type' => 'furnished', 'surface' => 65, 'rooms' => 3, 'bedrooms' => 2,
                'deposit' => 100000, 'check_in_from' => '15:00', 'check_out_until' => '11:00', 'amenities' => ['wifi', 'air_conditioning', 'hot_water'],
            ]],
            ['Appartement trois chambres à Bonapriso', 'Three-bedroom flat in Bonapriso', 250000, [
                'property_type' => 'apartment', 'rental_type' => 'long_term', 'surface' => 110, 'rooms' => 5, 'bedrooms' => 3,
                'charges' => 20000, 'deposit_months' => 2, 'advance_months' => 6, 'amenities' => ['parking', 'security', 'balcony'],
            ]],
            ['Studio meublé à Bonapriso', 'Furnished studio in Bonapriso', 25000, [
                'property_type' => 'studio', 'rental_type' => 'furnished', 'surface' => 30, 'rooms' => 1, 'bedrooms' => 0,
                'deposit' => 50000, 'check_in_from' => '14:00', 'check_out_until' => '10:00', 'amenities' => ['wifi', 'air_conditioning'],
            ]],
            ['Maison à Bonapriso', 'House in Bonapriso', 400000, [
                'property_type' => 'house', 'rental_type' => 'long_term', 'surface' => 200, 'rooms' => 8, 'bedrooms' => 4,
                'charges' => 30000, 'deposit_months' => 3, 'advance_months' => 12, 'amenities' => ['parking', 'security', 'hot_water'],
            ]],
            // À vendre, et un terrain à louer (décision 2026-12-06-contrat-vente) : une maison négociable, une chambre, un
            // terrain avec titre foncier.
            ['Maison à vendre à Bonapriso', 'House for sale in Bonapriso', 85000000, [
                'rental_type' => 'sale', 'property_type' => 'house', 'negotiable' => true, 'surface' => 220, 'rooms' => 8, 'bedrooms' => 4,
                'amenities' => ['parking', 'security'],
            ]],
            ['Chambre à vendre à Bonapriso', 'Room for sale in Bonapriso', 6000000, [
                'rental_type' => 'sale', 'property_type' => 'room', 'negotiable' => false, 'surface' => 18, 'rooms' => 1, 'bedrooms' => 1,
                'amenities' => [],
            ]],
            ['Terrain à vendre à Bonapriso', 'Land for sale in Bonapriso', 30000000, [
                'rental_type' => 'sale', 'property_type' => 'land', 'negotiable' => true, 'land_title' => 'yes', 'surface' => 600,
                'amenities' => [],
            ]],
            ['Terrain à louer à Bonapriso', 'Land for rent in Bonapriso', 100000, [
                'property_type' => 'land', 'rental_type' => 'long_term', 'surface' => 400, 'deposit_months' => 2,
                'amenities' => [],
            ]],
        ]],
    ];

    /** Un message répété jusqu'à la longueur maximale d'un message de demande. */
    private const LONG_MESSAGE = 'Bonjour, je viens à Douala pour une mission de travail de trois jours et je cherche un logement calme, proche d’Akwa, avec une bonne connexion internet pour travailler le soir. ';

    /**
     * Les étapes suivantes, dans l'ordre : accepter (les demandes en attente qui
     * chevauchent sont refusées), refuser (avec un motif), annuler (par le visiteur).
     *
     * @var list<array{string, string, string|null}>
     */
    private const ANSWERS = [
        ['view_accepted', 'accept', null],
        ['flat_refused', 'refuse', 'Le logement est en travaux à ces dates.'],
        ['short_cancelled', 'accept', null],
        ['visit_accepted', 'accept', null],
        ['upscale_cancelled', 'cancel', null],
        ['visit_refused', 'refuse', 'La maison vient d’être louée.'],
        ['short_cancelled', 'cancel', null],
    ];

    /**
     * Les 20 logements du membre.
     */
    private function offers(User $member, Country $cameroon): void
    {
        $addresses = $this->addresses($member, $cameroon);
        foreach (self::OFFERS as $index => [$fr, $en, $rentalType, $type, $surface, $rooms, $bedrooms, $price, $charges]) {
            $furnished = $rentalType === RentalTypeEnum::FURNISHED->value;
            $bare = in_array($index, self::WITHOUT_FEES, true);
            $offer = Offer::query()->create([
                'user_id' => $member->getKey(),
                'country_id' => $cameroon->getKey(),
                'title' => ['fr' => $fr, 'en' => $en],
                'description' => [
                    'fr' => 'Logement de démonstration, proche des commerces et des transports.',
                    'en' => 'Demo home, close to shops and transport.',
                ],
                // 16 publiées, 2 brouillons, 2 archivées.
                'status' => match (true) {
                    $index >= 18 => OfferStatusEnum::ARCHIVED,
                    $index >= 16 => OfferStatusEnum::DRAFT,
                    default => OfferStatusEnum::PUBLISHED,
                },
                'price' => $price,
                'details' => [
                    'property_type' => $type,
                    'rental_type' => $rentalType,
                    'surface' => $surface,
                    'rooms' => $rooms,
                    'bedrooms' => $bedrooms,
                    // Pas de date de disponibilité pour un meublé (décision 2026-11-20-disponibilite-sans-meuble).
                    'available_from' => $furnished ? null : now()->addDays(7 * ($index % 6))->toDateString(),
                    // Les logements de `WITHOUT_FEES` n'en ont aucun : un exemple de lignes vides masquées
                    // (décision 2026-11-20-lignes-vides-masquees).
                    'charges' => $furnished || $bare ? null : $charges,
                    // Caution et avance de loyer d'une location non meublée (décision 2026-11-20-caution-avance-loyer).
                    'deposit_months' => $furnished || $bare ? null : 2,
                    'advance_months' => $furnished || $bare ? null : [3, 6, 12][$index % 3],
                    // La caution d'un meublé, un montant (décision 2026-11-20-caution-meuble).
                    'deposit' => $furnished && ! $bare ? [50000, 100000][$index % 2] : null,
                    'feature_flags' => $this->equipment(self::AMENITY_SETS[$index % count(self::AMENITY_SETS)]),
                ],
            ]);
            $offer->offerAddress()->create(['address_id' => $addresses[$index % count($addresses)]]);
        }
    }

    /**
     * Les logements publiés d'un autre membre, le premier visiteur : un meublé, une location et une
     * colocation. Le compte de démonstration peut les voir sans en être propriétaire, les mettre en
     * favori, y faire une demande (décisions 2026-11-21-demo-logement-autre-membre et
     * 2026-11-21-demo-autre-membre-location-colocation). Rejouable : chacun créé une seule fois,
     * tous à la même adresse.
     */
    private function otherOffer(Country $cameroon): void
    {
        $owner = User::query()->where('email', 'demo-visiteur-1@example.test')->firstOrFail();
        // Identifié : ses offres sont visibles des autres (décision 2026-11-29-offres-des-membres-identifies).
        $owner->forceFill(['identified_at' => $owner->identified_at ?? now()])->save();
        $addressId = Offer::query()->where('user_id', $owner->getKey())->where('title->fr', self::OTHER_OFFERS[0][0]['fr'])->first()?->offerAddress?->address_id;

        foreach (self::OTHER_OFFERS as [$title, $description, $price, $details]) {
            if (Offer::query()->where('user_id', $owner->getKey())->where('title->fr', $title['fr'])->exists()) {
                continue;
            }

            if ($addressId === null) {
                $address = app(UserAddressService::class)->attach($owner, [
                    'gender' => 'male', 'first_name' => $owner->first_name, 'last_name' => $owner->last_name,
                    'region_id' => $this->region($cameroon, 'Douala'), 'street' => 'Rue Joss 8', 'zip' => '', 'city' => 'Douala',
                ]);
                $addressId = $address->address_id;
            }

            $offer = Offer::query()->create([
                'user_id' => $owner->getKey(),
                'country_id' => $cameroon->getKey(),
                'title' => $title,
                'description' => $description,
                'status' => OfferStatusEnum::PUBLISHED,
                'price' => $price,
                // Les codes d'équipement deviennent les ids de leurs cases (décision 2026-11-25-equipements-en-categories).
                'details' => [...array_diff_key($details, ['amenities' => true]), 'feature_flags' => $this->equipment((array) ($details['amenities'] ?? []))],
            ]);
            $offer->offerAddress()->create(['address_id' => $addressId]);
        }

        $this->photos($owner);
    }

    /**
     * Les logements publiés des visiteurs 2 et 3 (`VISITOR_OFFERS`), identifiés pour que leurs offres soient visibles
     * des autres, chacun à une adresse de son quartier, deux photos par logement. Rejouable : chaque logement créé une
     * seule fois (même titre), à l'adresse de ceux déjà créés.
     */
    private function visitorOffers(Country $cameroon): void
    {
        foreach (self::VISITOR_OFFERS as $number => [$district, $city, $offers]) {
            $owner = User::query()->where('email', 'demo-visiteur-'.$number.'@example.test')->firstOrFail();
            $owner->forceFill(['identified_at' => $owner->identified_at ?? now()])->save();
            $titles = array_map(fn (array $offer): string => $offer[0], $offers);
            $addressId = Offer::query()->where('user_id', $owner->getKey())->whereIn('title->fr', $titles)->first()?->offerAddress?->address_id;

            foreach ($offers as [$fr, $en, $price, $details]) {
                if (Offer::query()->where('user_id', $owner->getKey())->where('title->fr', $fr)->exists()) {
                    continue;
                }

                $addressId ??= app(UserAddressService::class)->attach($owner, [
                    'gender' => 'male', 'first_name' => $owner->first_name, 'last_name' => $owner->last_name,
                    'region_id' => $this->region($cameroon, $city), 'street' => 'Rue de '.$district, 'zip' => '', 'city' => $city,
                ])->address_id;

                $offer = Offer::query()->create([
                    'user_id' => $owner->getKey(),
                    'country_id' => $cameroon->getKey(),
                    'title' => ['fr' => $fr, 'en' => $en],
                    'description' => [
                        'fr' => 'Logement de démonstration d’un autre membre, à '.$district.'.',
                        'en' => 'Demo home of another member, in '.$district.'.',
                    ],
                    'status' => OfferStatusEnum::PUBLISHED,
                    'price' => $price,
                    'details' => [...array_diff_key($details, ['amenities' => true]), 'feature_flags' => $this->equipment((array) $details['amenities'])],
                ]);
                $offer->offerAddress()->create(['address_id' => $addressId]);
            }

            $this->photos($owner);
        }
    }

    /**
     * Les ventes du membre (décision 2026-12-06-demo-ventes-du-membre) : titre fr et en, adresse (rang dans `ADDRESSES`),
     * prix, détails.
     *
     * @var list<array{string, string, int, int, array<string, mixed>}>
     */
    private const MEMBER_SALES = [
        ['Appartement à vendre à Bonapriso', 'Flat for sale in Bonapriso', 0, 65000000, [
            'property_type' => 'apartment', 'negotiable' => true, 'surface' => 110, 'rooms' => 4, 'bedrooms' => 3,
            'amenities' => ['parking', 'security', 'balcony'],
        ]],
        ['Chambre à vendre à Akwa', 'Room for sale in Akwa', 1, 5000000, [
            'property_type' => 'room', 'negotiable' => false, 'surface' => 16, 'rooms' => 1, 'bedrooms' => 1,
            'amenities' => ['hot_water'],
        ]],
        ['Maison à vendre à Bonamoussadi', 'House for sale in Bonamoussadi', 2, 95000000, [
            'property_type' => 'house', 'negotiable' => true, 'surface' => 240, 'rooms' => 8, 'bedrooms' => 4,
            'amenities' => ['parking', 'security', 'hot_water'],
        ]],
        ['Terrain à vendre à Bastos', 'Land for sale in Bastos', 4, 40000000, [
            'property_type' => 'land', 'negotiable' => true, 'land_title' => 'yes', 'surface' => 800,
            'amenities' => [],
        ]],
    ];

    /** Les ventes du membre, publiées, ajoutées si elles manquent (rejouable, par titre). */
    private function memberSales(User $member, Country $cameroon): void
    {
        $addresses = $this->addresses($member, $cameroon);
        foreach (self::MEMBER_SALES as [$fr, $en, $address, $price, $details]) {
            if (Offer::query()->where('user_id', $member->getKey())->where('title->fr', $fr)->exists()) {
                continue;
            }
            $offer = Offer::query()->create([
                'user_id' => $member->getKey(),
                'country_id' => $cameroon->getKey(),
                'title' => ['fr' => $fr, 'en' => $en],
                'description' => [
                    'fr' => 'Bien de démonstration à vendre, visite sur demande.',
                    'en' => 'Demo property for sale, visits on request.',
                ],
                'status' => OfferStatusEnum::PUBLISHED,
                'price' => $price,
                'details' => ['rental_type' => 'sale', ...array_diff_key($details, ['amenities' => true]), 'feature_flags' => $this->equipment((array) $details['amenities'])],
            ]);
            $offer->offerAddress()->create(['address_id' => $addresses[$address]]);
        }
    }

    /**
     * Deux photos dessinées par logement qui n'en a pas encore (rejouable).
     */
    private function photos(User $member): void
    {
        Offer::query()->where('user_id', $member->getKey())->orderBy('id')->get()->each(function (Offer $offer, int $index): void {
            if ($offer->getMedia(Offer::PHOTOS)->isNotEmpty()) {
                return;
            }

            $type = (string) ($offer->detail('property_type') ?? 'apartment');

            // Optimisées comme depuis l'app (décision 2026-11-24-avatar-photos-offre-conversions).
            foreach ([0, 1] as $shot) {
                $path = (string) tempnam(sys_get_temp_dir(), 'demo');
                file_put_contents($path, DemoPhoto::jpeg($type, $index + $shot * 3));
                try {
                    app(OfferPhotoService::class)->store($offer, $path, "demo-{$offer->getKey()}-{$shot}");
                } finally {
                    unlink($path);
                }
            }
        });
    }

    /**
     * Les adresses du membre à Douala et Yaoundé, créées si besoin.
     *
     * @return list<int> identifiants des adresses partagées
     */
    private function addresses(User $member, Country $cameroon): array
    {
        $userAddressService = app(UserAddressService::class);
        $ids = [];

        foreach (self::ADDRESSES as [$street, $zip, $city]) {
            $existing = $member->addresses()->whereHas('address', fn ($query) => $query->where('street', $street))->first();
            $entry = $existing ?? $userAddressService->attach($member, [
                'gender' => 'female', 'first_name' => 'Awa', 'last_name' => 'Ngono',
                // La région donne le pays (décision 2026-12-07-adresse-pays-region-facultative).
                'region_id' => $this->region($cameroon, $city), 'street' => $street, 'zip' => $zip, 'city' => $city,
            ]);
            $ids[] = (int) ($entry instanceof UserAddress ? $entry->address_id : 0);
        }

        return $ids;
    }

    /**
     * Une adresse de résidence pour le membre et chaque visiteur : leur ville, leur région et leur pays se lisent
     * dans elle (décision 2026-12-07-pays-region-de-la-residence). Rejouable : la résidence est modifiée.
     */
    private function residences(User $member, Country $cameroon): void
    {
        $userAddressService = app(UserAddressService::class);
        $people = [
            [$member, 'Rue Joss 12', 'Douala'],
            [User::query()->where('email', 'demo-visiteur-1@example.test')->first(), 'Boulevard de la Liberté 45', 'Douala'],
            [User::query()->where('email', 'demo-visiteur-2@example.test')->first(), 'Avenue Kennedy 8', 'Yaoundé'],
            [User::query()->where('email', 'demo-visiteur-3@example.test')->first(), 'Rue Njo-Njo 3', 'Douala'],
        ];

        foreach ($people as [$person, $street, $city]) {
            if ($person instanceof User) {
                $userAddressService->saveResidence($person, ['country_id' => $cameroon->getKey(), 'region' => $this->region($cameroon, $city), 'street' => $street, 'city' => $city]);
            }
        }
    }

    /**
     * La région d'une ville de démonstration : Douala dans le Littoral, Yaoundé dans le Centre (décision
     * 2026-11-25-region-de-l-adresse), créée si elle manque.
     */
    private function region(Country $cameroon, string $city): int
    {
        $name = str_starts_with(strtolower($city), 'douala') ? 'Littoral' : 'Centre';
        $region = Region::query()->where('country_id', $cameroon->getKey())->where('name->fr', $name)->first()
            ?? Region::query()->create(['country_id' => $cameroon->getKey(), 'name' => ['fr' => $name, 'en' => $name], 'active' => true]);

        return (int) $region->getKey();
    }

    /**
     * Équipements des logements, tour à tour (décision 2026-11-19-contrat-multiselect-intervalle-equipements).
     *
     * @var list<list<string>>
     */
    private const AMENITY_SETS = [
        ['wifi', 'parking', 'security'],
        ['wifi', 'air_conditioning', 'hot_water', 'tv'],
        ['parking', 'generator', 'water_tank', 'security'],
        ['wifi', 'equipped_kitchen', 'washing_machine'],
        ['wifi', 'parking', 'air_conditioning', 'generator', 'pool', 'balcony'],
        [],
    ];

    /**
     * Les équipements des logements de démonstration qui n'en ont pas encore (rejouable).
     */
    private function amenities(User $member): void
    {
        Offer::query()->where('user_id', $member->getKey())->orderBy('id')->get()->values()->each(function (Offer $offer, int $index): void {
            if ($offer->detail('feature_flags') === null) {
                $offer->update(['details' => [...($offer->details ?? []), 'feature_flags' => $this->equipment(self::AMENITY_SETS[$index % count(self::AMENITY_SETS)])]]);
            }
        });
    }

    /**
     * Les ids des cases « Équipements » de ces codes (décision 2026-11-25-equipements-en-categories).
     *
     * @param  list<string>  $codes
     * @return list<string>
     */
    private function equipment(array $codes): array
    {
        $domain = app(DomainRegistry::class)->active();

        return $domain instanceof RentalDomain ? $domain->flagIds('feature_flags', $codes) : [];
    }

    /**
     * Les heures d'arrivée (14:00) et de départ (11:00) des meublés qui n'en ont pas encore
     * (décision 2026-11-20-heures-arrivee-depart). Rejouable.
     */
    private function hours(User $member): void
    {
        Offer::query()->where('user_id', $member->getKey())->get()->each(function (Offer $offer): void {
            if ($offer->detail('rental_type') === RentalTypeEnum::FURNISHED->value && $offer->detail('check_in_from') === null) {
                $offer->update(['details' => [...($offer->details ?? []), 'check_in_from' => '14:00', 'check_out_until' => '11:00']]);
            }
        });
    }

    /**
     * Le nombre de salles de bain des logements de `$owner`, là où il manque (décision 2026-11-21-salles-de-bain) :
     * une pour un studio, une chambre ou jusqu'à deux chambres ; deux à partir de trois chambres. Rejouable.
     */
    private function bathrooms(User $owner): void
    {
        Offer::query()->where('user_id', $owner->getKey())->get()->each(function (Offer $offer): void {
            if ($offer->detail('bathrooms') !== null) {
                return;
            }

            $bedrooms = (int) $offer->detail('bedrooms');
            $offer->update(['details' => [...($offer->details ?? []), 'bathrooms' => $bedrooms >= 3 ? 2 : 1]]);
        });
    }

    /**
     * Le téléphone et l'e-mail de contact des logements de `$owner` : ses coordonnées de démonstration, là où
     * ils manquent (décision 2026-11-21-contact-offre). Rejouable.
     */
    private function contacts(User $owner): void
    {
        Offer::query()->where('user_id', $owner->getKey())->whereNull('phone')->update(['phone' => $owner->phone]);
        Offer::query()->where('user_id', $owner->getKey())->whereNull('email')->update(['email' => $owner->email]);
    }

    /** @var list<array{string, string}> prénom, nom des visiteurs */
    private const REVIEWERS = [
        ['Jean', 'Mbarga'],
        ['Paul', 'Etoa'],
        ['Samuel', 'Fotso'],
    ];

    /** La présentation des visiteurs, par rang : le premier seulement (décision 2026-12-07-page-membre-identifie-pays). */
    private const VISITOR_DESCRIPTIONS = [
        "Ingénieur installé à Douala, je me rends souvent à Yaoundé, où je loue et vends aussi quelques biens. N'hésitez pas à m'écrire.",
    ];

    /**
     * Avis de chaque visiteur : rang du logement publié, note, commentaire.
     *
     * @var list<list<array{int, int, string}>>
     */
    private const REVIEWS = [
        [
            [0, 5, 'Appartement très propre, propriétaire disponible. Je recommande.'],
            [1, 4, 'Studio bien situé à Akwa, un peu bruyant le soir.'],
            [2, 5, 'Grande maison, idéale pour une famille. Quartier calme.'],
            [4, 4, 'Belle vue, appartement conforme aux photos.'],
            [7, 3, 'Chambre correcte mais petite pour le prix.'],
            [10, 5, 'Parfait pour un court séjour, tout est fourni.'],
        ],
        [
            [0, 4, 'Bon rapport qualité-prix à Bonapriso.'],
            [1, 3, 'Coupures d’eau fréquentes, sinon rien à dire.'],
            [3, 4, 'Colocation sympathique, bonne ambiance.'],
            [4, 5, 'Séjour excellent, je reviendrai.'],
            [9, 4, 'Appartement meublé confortable, climatisation efficace.'],
        ],
        [
            [0, 5, 'Accueil chaleureux et logement impeccable.'],
            [2, 4, 'Jardin agréable, cuisine un peu ancienne.'],
            [5, 4, 'Lumineux et pratique, proche des commerces.'],
            [14, 5, 'Haut standing, vraiment au niveau.'],
        ],
    ];

    /** @var list<array{string, string, string}> rue, code, ville */
    private const ADDRESSES = [
        ['Rue Njo-Njo, Bonapriso', '00237', 'Douala'],
        ['Boulevard de la Liberté, Akwa', '00237', 'Douala'],
        ['Rue de Kotto, Bonamoussadi', '00237', 'Douala'],
        ['Avenue Kennedy, Centre', '00237', 'Yaoundé'],
        ['Rue de Bastos', '00237', 'Yaoundé'],
    ];

    /**
     * Titre fr, titre en, type de location, type de logement, surface, pièces, chambres, prix (XAF), charges.
     *
     * @var list<array{string, string, string, string, int, float|int, int, int, int}>
     */
    private const OFFERS = [
        ['Appartement 3 pièces à Bonapriso', '3-room flat in Bonapriso', 'long_term', 'apartment', 85, 3, 2, 250000, 15000],
        ['Studio meublé à Akwa', 'Furnished studio in Akwa', 'furnished', 'studio', 30, 1, 0, 25000, 0],
        ['Maison familiale à Bonamoussadi', 'Family house in Bonamoussadi', 'long_term', 'house', 160, 5, 4, 400000, 25000],
        ['Chambre en colocation à Bastos', 'Room in a flat share in Bastos', 'shared', 'room', 14, 1, 1, 60000, 5000],
        ['Appartement meublé avec vue à Akwa', 'Furnished flat with a view in Akwa', 'furnished', 'apartment', 70, 3, 2, 45000, 0],
        ['Studio lumineux au centre de Yaoundé', 'Bright studio in central Yaoundé', 'long_term', 'studio', 28, 1, 0, 90000, 7000],
        ['Duplex 4 pièces à Bonapriso', '4-room duplex in Bonapriso', 'long_term', 'apartment', 120, 4, 3, 350000, 20000],
        ['Chambre meublée près de l’université', 'Furnished room near the university', 'shared', 'room', 12, 1, 1, 45000, 3000],
        ['Villa avec jardin à Bastos', 'Villa with garden in Bastos', 'long_term', 'house', 220, 6, 4, 650000, 40000],
        ['Appartement meublé 2 pièces à Bonamoussadi', 'Furnished 2-room flat in Bonamoussadi', 'furnished', 'apartment', 50, 2, 1, 35000, 0],
        ['Studio meublé pour courts séjours', 'Furnished studio for short stays', 'furnished', 'studio', 25, 1, 0, 20000, 0],
        ['Appartement 2 pièces à Akwa', '2-room flat in Akwa', 'long_term', 'apartment', 55, 2, 1, 150000, 10000],
        ['Colocation dans une grande maison', 'Flat share in a large house', 'shared', 'room', 16, 1, 1, 55000, 5000],
        ['Maison 3 chambres à Yaoundé', '3-bedroom house in Yaoundé', 'long_term', 'house', 110, 4, 3, 300000, 15000],
        ['Appartement meublé haut standing', 'Upscale furnished flat', 'furnished', 'apartment', 95, 4, 3, 60000, 0],
        ['Studio à Bonamoussadi', 'Studio in Bonamoussadi', 'long_term', 'studio', 25, 1, 0, 80000, 5000],
        ['Appartement 3 pièces en préparation', '3-room flat (draft)', 'long_term', 'apartment', 80, 3, 2, 220000, 12000],
        ['Chambre meublée à Bonamoussadi', 'Furnished room in Bonamoussadi', 'shared', 'room', 13, 1, 1, 50000, 3000],
        ['Studio meublé au centre de Yaoundé', 'Furnished studio in central Yaoundé', 'furnished', 'studio', 27, 1, 0, 22000, 0],
        ['Maison à louer à Bastos', 'House for rent in Bastos', 'long_term', 'house', 140, 5, 3, 380000, 20000],
    ];
}
