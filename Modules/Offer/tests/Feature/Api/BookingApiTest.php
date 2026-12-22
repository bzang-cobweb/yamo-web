<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\Channels\SmsChannel;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingStepEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Http\Resources\BookingResource;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferQuestion;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Notifications\BookingRequestAccepted;
use Modules\Offer\Notifications\BookingRequestCancelled;
use Modules\Offer\Notifications\BookingRequestReceived;
use Modules\Offer\Notifications\BookingRequestRefused;
use Tests\TestCase;

/**
 * Réservations et visites (décision 2026-11-19-contrat-reservations) : le bouton de
 * la fiche, la demande, la réponse du propriétaire, l'annulation, les listes du
 * profil et les e-mails et SMS.
 */
class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    private int $phones = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        // Qui est prévenu, de quoi, sur quels canaux ; l'envoi réel est testé dans BookingNotificationsTest.
        Notification::fake();
    }

    private function member(array $attributes = []): User
    {
        $user = User::factory()->create(['locale' => 'fr', 'email_verified_at' => now(), ...$attributes]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function asUser(User $user): static
    {
        // Un autre compte à chaque appel : le garde ne garde pas le précédent.
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }

    private function home(bool $furnished, ?User $owner = null): Offer
    {
        $owner ??= $this->member(['phone' => '+23769000010'.(++$this->phones), 'phone_verified_at' => now()]);

        return Offer::factory()->for($owner, 'user')->create([
            'status' => 'published', 'price' => '45000',
            'details' => ['property_type' => 'studio', 'rental_type' => ($furnished ? 'furnished' : 'long_term')],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function stay(array $overrides = []): array
    {
        return ['check_in' => today()->addDays(5)->toDateString(), 'check_out' => today()->addDays(8)->toDateString(), 'guests' => '2', 'message' => 'Bonjour !', ...$overrides];
    }

    public function test_the_offer_page_serves_the_button_by_type_and_never_to_its_owner(): void
    {
        $furnished = $this->home(true);
        $unfurnished = $this->home(false);

        // Un visiteur le voit aussi : l'app le mène d'abord à la connexion.
        $this->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson("/api/v1/offers/{$furnished->getKey()}")
            // Le lien du formulaire et où il s'ouvre, décidés par le serveur : un panneau (décision 2026-12-06-ouverture-servie).
            // Une meublée : séjour ou visite au choix, « Demander » (décision 2026-12-06-contrat-vente).
            ->assertJsonPath('data.booking', ['type' => 'stay', 'label' => 'Réserver', 'form' => 'offer.booking', 'link' => '/forms/offer.booking?record='.$furnished->getKey(), 'opens_in' => 'sheet']);
        $this->asUser($this->member())->getJson("/api/v1/offers/{$unfurnished->getKey()}")
            ->assertJsonPath('data.booking', ['type' => 'visit', 'label' => 'Réserver une visite', 'form' => 'offer.booking', 'link' => '/forms/offer.booking?record='.$unfurnished->getKey(), 'opens_in' => 'sheet']);
        // Son auteur voit la même barre : « Réserver », ni « Modifier » ni « Retirer » (décision
        // 2026-12-04-barre-fiche-sans-proprietaire).
        $this->asUser($furnished->user)->getJson("/api/v1/offers/{$furnished->getKey()}")
            ->assertJsonPath('data.booking', ['type' => 'stay', 'label' => 'Réserver', 'form' => 'offer.booking', 'link' => '/forms/offer.booking?record='.$furnished->getKey(), 'opens_in' => 'sheet'])
            ->assertJsonPath('data.edit', null)
            ->assertJsonPath('data.delete', null)
            ->assertJsonPath('data.status', null);
        $this->asUser($this->member())->getJson("/api/v1/offers/{$furnished->getKey()}")->assertJsonPath('data.edit', null);
        // Son auteur ouvre le formulaire, comme les autres ; l'envoi lui est refusé, avec un message (décision
        // 2026-12-06-demande-sur-sa-propre-offre).
        $this->asUser($unfurnished->user)->getJson('/api/v1/forms/offer.booking?record='.$unfurnished->getKey())->assertOk();
        $this->asUser($unfurnished->user)->postJson("/api/v1/offers/{$unfurnished->getKey()}/bookings", ['check_in' => now()->addDays(3)->toDateString()])
            ->assertForbidden()
            ->assertJsonPath('message', 'Vous ne pouvez pas faire de réservation sur votre propre annonce.');
        // Le titre composé, sous le titre (décision 2026-11-22-fiche-titres-centres).
        $this->asUser($this->member())->getJson("/api/v1/offers/{$furnished->getKey()}")->assertJsonPath('data.composed_title', OfferCardTitle::of($furnished, 'fr')[1])
            // Plus de date de publication (décision 2026-12-19-fiche-sans-date-de-publication).
            ->assertJsonPath('data.published_on', null);
        $this->asUser($this->member())->getJson("/api/v1/offers/{$furnished->getKey()}")->assertJsonPath('data.delete', null);
        $this->withHeaders(['X-Country' => 'CM'])->getJson("/api/v1/offers/{$unfurnished->getKey()}")->assertJsonPath('data.edit', null);
    }

    public function test_today_is_the_day_of_the_offer_country(): void
    {
        // Décision 2026-11-25-fuseau-par-pays : à 23:30 UTC, il est déjà 00:30 le lendemain à Douala.
        Country::query()->where('code', 'CM')->update(['timezone' => 'Africa/Douala']);
        $this->travelTo(Carbon::parse('2026-07-11 23:30:00', 'UTC'));
        $offer = $this->home(true);

        $this->asUser($this->member())->getJson('/api/v1/forms/offer.booking?record='.$offer->getKey())
            ->assertJsonPath('data.fields.1.range.min', '2026-07-12')
            ->assertJsonPath('data.fields.2.range.min', '2026-07-13');
        // Le 11, déjà passé au Cameroun, est refusé.
        $this->asUser($this->member())->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $this->stay(['check_in' => '2026-07-11', 'check_out' => '2026-07-14']))
            ->assertJsonValidationErrors('check_in');
        $this->asUser($this->member())->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $this->stay(['check_in' => '2026-07-12', 'check_out' => '2026-07-14']))
            ->assertNoContent();
    }

    public function test_the_form_asks_dates_and_guests_for_a_stay_and_a_date_for_a_visit(): void
    {
        $guest = $this->member();
        $offer = $this->home(true);
        $stay = $this->asUser($guest)->getJson('/api/v1/forms/offer.booking?record='.$offer->getKey())->assertOk();
        // Le titre de l'annonce sous le titre du panneau (décision 2026-12-19-reserver-sous-titre-annonce).
        $this->assertSame($offer->getTranslation('title', 'fr'), $stay->json('data.navigation_subtitle'));
        // Une meublée : « Je demande » un séjour ou une visite, puis les champs du choix (décision 2026-12-06-contrat-vente).
        $this->assertSame(['type', 'check_in', 'check_out', 'guests', 'visit_date', 'message'], array_column($stay->json('data.fields'), 'name'));
        $fields = collect($stay->json('data.fields'))->keyBy('name');
        $this->assertSame([['stay', 'Un séjour'], ['visit', 'Une visite']], array_map(fn (array $option): array => [$option['value'], $option['label']], $fields['type']['options']));
        $this->assertSame(['segmented', 'stay'], [$fields['type']['type'], $fields['type']['default']]);
        $this->assertSame(['stay', ''], $fields['check_in']['visible_when']['values']);
        $this->assertSame(['visit'], $fields['visit_date']['visible_when']['values']);
        // Séjour ou visite au choix : le panneau à sa hauteur maximale (décision 2026-12-06-demande-meublee-hauteur-max).
        $this->assertFalse($stay->json('data.fit_content'));
        $stay->assertJsonPath('data.title', 'Réserver')
            // Le prix par jour, tel que la fiche l'affiche (espaces insécables compris).
            ->assertJsonPath('data.fields.2.help', app(DomainRegistry::class)->require()->formattedPrice($offer, 'fr').' ; le total figure dans le détail de la réservation une fois envoyée.');

        // Le calendrier : à partir d'aujourd'hui (le départ, de demain), un an au plus (décision 2026-11-19-bornes-des-dates).
        $stay->assertJsonPath('data.fields.1.range', ['min' => today()->toDateString(), 'max' => today()->addDays(365)->toDateString(), 'step' => null])
            ->assertJsonPath('data.fields.2.range.min', today()->addDay()->toDateString());

        $visit = $this->asUser($guest)->getJson('/api/v1/forms/offer.booking?record='.$this->home(false)->getKey())->assertOk();
        // Une seule date de visite (décision 2026-11-22-visite-une-seule-date).
        $this->assertSame(['check_in', 'message'], array_column($visit->json('data.fields'), 'name'));
        $visit->assertJsonPath('data.title', 'Réserver une visite')->assertJsonPath('data.fields.0.label', 'Date souhaitée');
        // Une visite seule : le panneau à la hauteur de ses champs (décision 2026-12-06-demande-hauteur-adaptee).
        $this->assertTrue($visit->json('data.fit_content'));
    }

    public function test_a_furnished_home_takes_a_visit_too_and_a_pending_stay_does_not_block_it(): void
    {
        // Décision 2026-12-06-contrat-vente et 2026-12-06-vente-arbitrages-audit : une meublée reçoit aussi des visites ;
        // un séjour en attente n'empêche pas une visite ; une seule visite en attente ; plusieurs visites le même jour.
        Notification::fake();
        $offer = $this->home(true);
        $guest = $this->member();
        $url = "/api/v1/offers/{$offer->getKey()}/bookings";
        $this->asUser($guest)->postJson($url, $this->stay())->assertNoContent();
        $day = today()->addDays(4)->toDateString();
        $this->asUser($guest)->postJson($url, ['type' => 'visit', 'visit_date' => $day, 'message' => 'Je passerai.'])->assertNoContent();
        $visit = Booking::query()->where('type', 'visit')->sole();
        $this->assertSame([$day, null, null, null], [$visit->check_in->toDateString(), $visit->check_out, $visit->guests, $visit->unit_price]);
        // Une seconde visite en attente : refusée.
        $this->asUser($guest)->postJson($url, ['type' => 'visit', 'visit_date' => today()->addDays(6)->toDateString()])->assertJsonValidationErrors('visit_date');
        // Un autre membre, le même jour : acceptée aussi ; les deux visites s'acceptent.
        $other = $this->member();
        $this->asUser($other)->postJson($url, ['type' => 'visit', 'visit_date' => $day])->assertNoContent();
        foreach (Booking::query()->where('type', 'visit')->get() as $booking) {
            $this->asUser($offer->user)->postJson("/api/v1/bookings/{$booking->getKey()}/accept")->assertNoContent();
        }
        $this->assertSame(2, Booking::query()->where('type', 'visit')->where('status', BookingStatusEnum::ACCEPTED)->count());
    }

    public function test_an_offer_for_sale_takes_visits_shows_its_sale_price_and_no_review(): void
    {
        // Décisions 2026-12-06-contrat-vente et 2026-12-06-vente-arbitrages-audit : une vente reçoit des visites ; « Info »
        // montre le prix de vente, pas un loyer ; pas d'avis, même après une visite terminée.
        $owner = $this->member(['phone' => '+237690000999', 'phone_verified_at' => now()]);
        $offer = Offer::factory()->for($owner, 'user')->create([
            'status' => 'published', 'price' => '45000000',
            'details' => ['rental_type' => 'sale', 'property_type' => 'house', 'negotiable' => true, 'bedrooms' => 3],
        ]);
        $guest = $this->member();
        $form = $this->asUser($guest)->getJson('/api/v1/forms/offer.booking?record='.$offer->getKey())->assertOk()->json('data');
        $this->assertSame(['Réserver une visite', ['check_in', 'message']], [$form['title'], array_column($form['fields'], 'name')]);
        $this->asUser($guest)->postJson("/api/v1/offers/{$offer->getKey()}/bookings", ['check_in' => today()->addDays(3)->toDateString()])->assertNoContent();
        $booking = Booking::query()->sole();
        $this->assertSame(BookingTypeEnum::VISIT, $booking->type);

        // Les lignes de la demande, celles de « Info » de son fil.
        $lines = collect((new BookingResource($booking->fresh('offer')))->resolve(request())['lines'])->keyBy('key');
        $this->assertSame('Prix de vente', $lines['price']['label']);
        $this->assertStringEndsWith(' · Négociable', $lines['price']['value']);
        $this->assertFalse($lines->has('charges'));

        $booking->update(['status' => BookingStatusEnum::COMPLETED]);
        $this->asUser($guest)->putJson("/api/v1/offers/{$offer->getKey()}/review", ['rating' => 5, 'comment' => 'Très bien.'])->assertForbidden();
        $this->assertNull($this->getJson("/api/v1/offers/{$offer->getKey()}")->json('data.reviews'));
    }

    public function test_a_stay_request_freezes_the_price_and_tells_the_owner_by_mail_and_sms(): void
    {
        $offer = $this->home(true);
        $guest = $this->member(['first_name' => 'Marie', 'last_name' => 'Curie']);

        $this->asUser($guest)->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $this->stay())->assertNoContent();

        $booking = Booking::query()->sole();
        $this->assertSame(BookingStatusEnum::PENDING, $booking->status);
        $this->assertSame(3, $booking->days());
        $this->assertSame('135000.00', $booking->total);
        $this->assertSame('XAF', $booking->currency);
        $this->assertSame(2, $booking->guests);
        $this->assertSame('Bonjour !', $booking->message);

        // Le propriétaire, par e-mail et SMS (adresse et numéro vérifiés).
        Notification::assertSentTo($offer->user, BookingRequestReceived::class, fn (BookingRequestReceived $notification, array $channels): bool => $notification->step === BookingStepEnum::RECEIVED && $notification->booking->is($booking) && $channels === ['mail', SmsChannel::class]);
        // Une seule alerte : le membre en est l'auteur et retrouve l'étape dans la conversation de la demande sans être
        // prévenu (décisions 2026-11-24-notifications-fil-de-groupe et 2026-12-09-contrat-sans-notifications).
        Notification::assertNotSentTo($guest, BookingRequestReceived::class);
        Notification::assertCount(1);
    }

    public function test_invalid_requests_are_refused(): void
    {
        $offer = $this->home(true);
        $guest = $this->member();
        $url = "/api/v1/offers/{$offer->getKey()}/bookings";

        $this->asUser($guest)->postJson($url, $this->stay(['check_in' => today()->subDay()->toDateString()]))->assertJsonValidationErrors('check_in');
        $this->asUser($guest)->postJson($url, $this->stay(['check_out' => today()->addDays(5)->toDateString()]))->assertJsonValidationErrors('check_out');
        $this->asUser($guest)->postJson($url, $this->stay(['check_out' => today()->addDays(400)->toDateString()]))->assertJsonValidationErrors('check_out');
        $this->asUser($guest)->postJson($url, $this->stay(['guests' => '0']))->assertJsonValidationErrors('guests');
        // Le nombre de voyageurs est obligatoire pour un séjour (logement meublé).
        $this->asUser($guest)->postJson($url, $this->stay(['guests' => '']))->assertJsonValidationErrors('guests');

        // Un meublé : une autre demande à d'autres dates, oui ; sur des dates qui chevauchent les siennes,
        // non (décision 2026-11-21-meuble-plusieurs-reservations).
        $this->asUser($guest)->postJson($url, $this->stay())->assertNoContent();
        $this->asUser($guest)->postJson($url, $this->stay(['check_in' => today()->addDays(7)->toDateString(), 'check_out' => today()->addDays(10)->toDateString()]))
            ->assertJsonValidationErrors(['check_in' => 'Vous avez déjà une réservation pour cette annonce sur ces dates.']);
        $this->asUser($guest)->postJson($url, $this->stay(['check_in' => today()->addDays(8)->toDateString(), 'check_out' => today()->addDays(11)->toDateString()]))->assertNoContent();

        // Pas la sienne ; pas une offre non publiée.
        $this->asUser($offer->user)->postJson($url, $this->stay())->assertForbidden();
        $draft = $this->home(true);
        $draft->update(['status' => 'draft']);
        $this->asUser($guest)->postJson("/api/v1/offers/{$draft->getKey()}/bookings", $this->stay())->assertNotFound();
        $this->assertSame(2, Booking::query()->count());
    }

    public function test_the_booking_form_has_its_panel_title_and_no_offer_title(): void
    {
        // Décision 2026-12-06-demande-sans-titre (remplace 2026-11-21-titre-offre-reservation) : le titre du panneau
        // (« Demander ») reste, plus le titre de l'offre en tête du formulaire.
        $offer = $this->home(true);
        $offer->update(['title' => ['fr' => 'Studio meublé à Bonanjo', 'en' => 'Furnished studio in Bonanjo']]);

        $this->asUser($this->member())->getJson("/api/v1/forms/offer.booking?record={$offer->getKey()}")->assertOk()
            ->assertJsonPath('data.title', 'Réserver')
            ->assertJsonPath('data.subtitle', null);
    }

    public function test_the_edit_and_cancel_forms_name_the_request_type(): void
    {
        // Décision 2026-11-26-formulaires-titre-type : « Modifier la demande de visite », « Annuler la demande de visite ».
        $guest = $this->member();
        $visit = Booking::factory()->for($this->home(false))->for($guest)->visit()->create(['check_in' => today()->addDays(5)]);

        // « Modifier la visite » dans la barre, le titre de l'offre en titre (décision 2026-12-10-modifier-reservation-titre).
        $editVisit = $this->asUser($guest)->getJson("/api/v1/forms/offer.booking.edit?record={$visit->getKey()}")->assertOk()->json('data');
        // Puis « Visite » dans la barre, le titre de l'offre dessous (décision 2026-12-17-accepter-refuser-titre-type-offre).
        $this->assertSame(['Visite', OfferCardTitle::of($visit->offer, 'fr')[0]], [$editVisit['navigation_title'], $editVisit['navigation_subtitle']]);
        // « Annuler la demande de visite » en titre du formulaire, le propriétaire dans la barre (décision
        // 2026-12-08-annuler-proprietaire-titre).
        // « Annuler la visite » dans la barre, le titre de l'offre en titre (décision 2026-12-10-annuler-visite-titre).
        $cancelVisit = $this->asUser($guest)->getJson("/api/v1/forms/offer.booking.cancel?record={$visit->getKey()}")->assertOk()->json('data');
        // Puis « Visite » dans la barre, le titre de l'offre dessous (décision 2026-12-17-accepter-refuser-titre-type-offre).
        $this->assertSame(['Visite', OfferCardTitle::of($visit->offer, 'fr')[0]], [$cancelVisit['navigation_title'], $cancelVisit['navigation_subtitle']]);
    }

    public function test_the_guest_edits_a_pending_request_from_its_card(): void
    {
        // Décision 2026-11-21-modifier-reservation.
        $offer = $this->home(true);
        $guest = $this->member();
        $pending = Booking::factory()->for($offer)->for($guest)->create(['check_in' => today()->addDays(5), 'check_out' => today()->addDays(8), 'guests' => 2, 'unit_price' => '45000.00', 'total' => '135000.00']);
        $accepted = Booking::factory()->for($offer)->for($guest)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays(20), 'check_out' => today()->addDays(22)]);

        // Plus de « Modifier » sur la carte : il est sur la page de la demande (décision 2026-11-22-reservations-coeur).
        $items = collect($this->asUser($guest)->getJson('/api/v1/lists/offer.bookings')->json('data.items'))->keyBy('id');
        $this->assertSame([], $items[(string) $pending->getKey()]['actions']);

        // Le formulaire, rempli de la demande.
        $form = $this->asUser($guest)->getJson("/api/v1/forms/offer.booking.edit?record={$pending->getKey()}")->assertOk()->json('data');
        // Le propriétaire dans la barre ; l'action en titre, centrée ; pas de sous-titre (décision
        // 2026-12-08-modifier-proprietaire-titre).
        // Puis « Séjour » dans la barre, le titre de l'offre dessous, plus de titre (décision
        // 2026-12-17-accepter-refuser-titre-type-offre).
        $this->assertSame(['Séjour', OfferCardTitle::of($pending->offer, 'fr')[0], null, null], [$form['navigation_title'], $form['navigation_subtitle'], $form['title'] ?? null, $form['subtitle']]);
        $pending->offer->setTranslations('title', [])->save();
        $this->assertNull((new BookingResource($pending->fresh()))->resolve(request())['composed_title']);
        $this->assertSame('Enregistrer', $form['submit']['label']);
        $this->assertSame(['method' => 'PUT', 'endpoint' => '/v1/bookings/'.$pending->getKey()], array_intersect_key($form['submit'], ['method' => 1, 'endpoint' => 1]));
        $defaults = array_column($form['fields'], 'default', 'name');
        $this->assertSame([today()->addDays(5)->toDateString(), today()->addDays(8)->toDateString(), '2'], [$defaults['check_in'], $defaults['check_out'], $defaults['guests']]);

        // Ses propres dates ne la gênent pas ; le total suit les nouvelles dates.
        $this->asUser($guest)->putJson('/api/v1/bookings/'.$pending->getKey(), $this->stay(['check_in' => today()->addDays(6)->toDateString(), 'check_out' => today()->addDays(10)->toDateString(), 'guests' => '3']))->assertNoContent();
        $pending->refresh();
        $this->assertSame([today()->addDays(6)->toDateString(), 3, '180000.00'], [$pending->check_in->toDateString(), $pending->guests, $pending->total]);
        // Pas sur les dates de sa demande acceptée.
        $this->asUser($guest)->putJson('/api/v1/bookings/'.$pending->getKey(), $this->stay(['check_in' => today()->addDays(21)->toDateString(), 'check_out' => today()->addDays(23)->toDateString()]))->assertJsonValidationErrors('check_in');

        // Une demande acceptée ne se modifie plus ; celle d'un autre : 404.
        $this->asUser($guest)->putJson('/api/v1/bookings/'.$accepted->getKey(), $this->stay())->assertForbidden();
        $this->asUser($this->member())->putJson('/api/v1/bookings/'.$pending->getKey(), $this->stay())->assertNotFound();
    }

    public function test_the_booking_form_details_the_price_before_sending(): void
    {
        // Décision 2026-12-10-prix-des-reserver.
        $guest = $this->member();
        $furnished = $this->home(true);
        $furnished->update(['details' => [...$furnished->details, 'deposit' => 100000]]);
        $fields = collect($this->asUser($guest)->getJson('/api/v1/forms/offer.booking?record='.$furnished->getKey())->assertOk()->json('data.fields'))->keyBy('name');
        $plain = fn (string $text): string => str_replace(["\u{202F}", "\u{00A0}"], ' ', $text);
        $this->assertSame($plain(app(DomainRegistry::class)->require()->formattedPrice($furnished, 'fr').' · Caution : 100 000 FCFA. Total : prix × durée + caution, dans le détail une fois envoyée.'), $plain((string) $fields['check_out']['help']));

        $monthly = $this->home(false);
        $monthly->update(['price' => '180000', 'details' => [...$monthly->details, 'deposit_months' => 2, 'advance_months' => 6]]);
        $visit = collect($this->asUser($guest)->getJson('/api/v1/forms/offer.booking?record='.$monthly->getKey())->assertOk()->json('data.fields'))->firstWhere('type', 'date');
        $this->assertStringEndsWith('à l’entrée : 2 mois de caution et 6 mois d’avance, soit 1 440 000 FCFA.', $plain((string) $visit['help']));
    }

    public function test_the_booking_forms_note_the_cancel_rule(): void
    {
        // Décision 2026-12-10-reservation-regle-annulation : à l'envoi comme à la modification, selon le réglage.
        $guest = $this->member();
        $visit = Booking::factory()->for($this->home(false))->for($guest)->visit()->create(['check_in' => today()->addDays(5)]);
        $note = fn (string $url): ?string => $this->asUser($guest)->getJson($url)->assertOk()->json('data.description');

        $this->assertSame("Vous pourrez l'annuler jusqu'à 48 heures avant la visite.", $note('/api/v1/forms/offer.booking.edit?record='.$visit->getKey()));
        $this->assertSame("Vous pourrez l'annuler jusqu'à 48 heures avant l'arrivée ou la visite.", $note('/api/v1/forms/offer.booking?record='.$this->home(true)->getKey()));
        Setting::query()->firstOrCreate([])->update(['cancel_notice_hours' => 0]);
        $this->assertSame("Vous pourrez l'annuler jusqu'à la veille de la visite.", $note('/api/v1/forms/offer.booking.edit?record='.$visit->getKey()));
        // Une visite n'a ni voyageurs ni total à montrer pour y répondre (décision 2026-12-10-repondre-voyageurs-total).
        $this->assertNull($visit->answerSummary('fr'));
    }

    public function test_the_guest_cancels_from_a_form_with_only_the_message_to_write(): void
    {
        // Décision 2026-11-21-annuler-depuis-le-detail.
        $offer = $this->home(true);
        $guest = $this->member();
        $accepted = Booking::factory()->for($offer)->for($guest)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays(5), 'check_out' => today()->addDays(8), 'guests' => 2, 'message' => 'Bonjour !']);

        $form = $this->asUser($guest)->getJson("/api/v1/forms/offer.booking.cancel?record={$accepted->getKey()}")->assertOk()->json('data');
        // Le propriétaire dans la barre ; l'action en titre, les dates dessous, centrés (décision
        // 2026-12-08-annuler-proprietaire-titre).
        // Puis « Séjour » dans la barre, le titre de l'offre dessous ; pas de titre, le type et les dates en sous-titre
        // (décision 2026-12-17-accepter-refuser-titre-type-offre).
        $this->assertSame(['Séjour', OfferCardTitle::of($accepted->offer, 'fr')[0], null, 'Séjour '.$accepted->period('fr'), 'start', null], [$form['navigation_title'], $form['navigation_subtitle'], $form['title'] ?? null, $form['subtitle'], $form['title_align'], $form['description']]);
        $this->assertSame('Annuler le séjour', $form['submit']['label']);
        $this->assertSame(['method' => 'POST', 'endpoint' => '/v1/bookings/'.$accepted->getKey().'/cancel'], array_intersect_key($form['submit'], ['method' => 1, 'endpoint' => 1]));
        // Le message de réussite dit le type de la demande (décision 2026-11-26-titres-type-de-demande).
        $this->assertSame('Réservation de séjour annulée.', $form['submit']['success']['message']);
        $fields = collect($form['fields'])->keyBy('name');
        // Le message seul, vide, à écrire : plus les dates ni les personnes.
        $this->assertSame(['message'], $fields->keys()->all());
        $this->assertTrue($fields['message']['required']);
        $this->assertNull($fields['message']['default']);

        // Les dates envoyées ne comptent pas ; le message est gardé pour le propriétaire.
        $this->asUser($guest)->postJson('/api/v1/bookings/'.$accepted->getKey().'/cancel', ['check_in' => today()->toDateString(), 'message' => '  Empêchement.  '])->assertNoContent();
        $accepted->refresh();
        $this->assertSame([BookingStatusEnum::CANCELLED, 'Empêchement.', today()->addDays(5)->toDateString()], [$accepted->status, $accepted->cancel_message, $accepted->check_in->toDateString()]);

        // Plus annulable : le formulaire est refusé.
        $this->asUser($guest)->getJson("/api/v1/forms/offer.booking.cancel?record={$accepted->getKey()}")->assertForbidden();
        // Sans message : refusée, la demande reste en attente (décision 2026-11-26-annulation-message-obligatoire).
        $pending = Booking::factory()->for($offer)->for($guest)->create(['check_in' => today()->addDays(30), 'check_out' => today()->addDays(31)]);
        $this->asUser($guest)->postJson('/api/v1/bookings/'.$pending->getKey().'/cancel')->assertUnprocessable()->assertJsonValidationErrors('message');
        $this->asUser($guest)->postJson('/api/v1/bookings/'.$pending->getKey().'/cancel', ['message' => '   '])->assertUnprocessable()->assertJsonValidationErrors('message');
        $this->assertSame(BookingStatusEnum::PENDING, $pending->refresh()->status);
    }

    public function test_a_visit_keeps_one_date_and_no_price(): void
    {
        $offer = $this->home(false);

        $this->asUser($this->member())->postJson("/api/v1/offers/{$offer->getKey()}/bookings", ['check_in' => today()->addDays(2)->toDateString()])->assertNoContent();

        $booking = Booking::query()->sole();
        $this->assertNull($booking->check_out);
        $this->assertNull($booking->guests);
        $this->assertNull($booking->total);
    }

    public function test_the_owner_answers_from_received_bookings_and_the_guest_is_told(): void
    {
        $offer = $this->home(true);
        $guest = $this->member(['phone' => '+237690000002', 'phone_verified_at' => now()]);
        $booking = Booking::factory()->for($offer)->for($guest)->create();
        $owner = $offer->user;

        // « Demandes reçues » dans « Mon espace », dès une demande reçue (décision 2026-12-08-mon-espace-demandes-recues).
        $this->assertContains('offer.bookings.received', array_column($this->asUser($owner)->getJson('/api/v1/auth/me/menu/space')->json('data'), 'list'));
        // Sur la carte : « Accepter » (confirmation, envoi) et « Refuser » (formulaire du refus).
        $item = $this->asUser($owner)->getJson('/api/v1/lists/offer.bookings.received')->assertOk()->json('data.items.0');
        // Comme une carte de « Messages » (décision 2026-12-10-demandes-comme-messages) : le membre en tête, sa photo ou
        // l'icône, son nom ; dessous, où en est la demande et le logement ; puis les dates. Sans pastille de statut.
        $this->assertNull($item['tag'] ?? null);
        // Le type et les dates en gras (décision 2026-12-19-cartes-recues-alignees).
        $this->assertSame([(string) $guest->display_name, 'avatar_inline', '', $offer->getTranslation('title', 'fr'), 'Séjour '.$booking->period('fr'), null], [$item['title'], $item['image_layout'], $item['initials'], $item['subtitle'], $item['highlight'], $item['detail'] ?? null]);
        $this->assertArrayNotHasKey('title_link', $item);
        $this->assertNull($item['rating']);
        // Sans total (décision 2026-11-22-demandes-sans-total) : en gras, les dates seules.
        // Ni menu ni bouton : la carte ouvre le détail de la demande (décision 2026-11-22-demandes-carte-seule) ; on
        // répond sur la page de la demande (décision 2026-12-02-repondre-sur-la-demande).
        $this->assertFalse($this->asUser($owner)->getJson('/api/v1/lists/offer.bookings.received')->json('data.menu'));
        $this->assertSame([], $item['actions']);
        $day = fn (): array => $this->asUser($owner)->getJson("/api/v1/offers/{$offer->getKey()}/calendar/{$booking->check_in->toDateString()}")->assertOk()->json('data.items.0.actions');
        // Dans le calendrier, la carte porte les boutons de sa page (décision 2026-12-07-calendrier-boutons-sur-les-cartes).
        $this->assertSame(['Accepter', 'Refuser'], array_column($day(), 'label'));
        // « Accepter » ouvre son formulaire, comme « Refuser » (décision 2026-11-22-accepter-avec-message).
        $accepting = $this->asUser($owner)->getJson('/api/v1/forms/offer.booking.accept?record='.$booking->getKey())->assertOk()->json('data');
        // Le membre dans la barre du panneau (décision 2026-12-07-panneau-membre-titre-type).
        // « Séjour » dans la barre, le titre de l'offre dessous (décision 2026-12-17-accepter-refuser-titre-type-offre).
        $this->assertSame(['Séjour', (string) $booking->user->display_name], [$accepting['navigation_title'], $accepting['avatar']['name']]);
        $this->assertNotEmpty($accepting['navigation_subtitle']);
        $this->assertStringNotContainsString((string) $accepting['navigation_subtitle'], (string) $accepting['subtitle']);
        // La photo, le nom et la ligne du client sont centrés ; le reste, en sous-titre, à gauche (demande du 2026-12-22).
        $this->assertSame(['Pas encore de note · Membre depuis '.$booking->user->created_at->copy()->locale('fr')->isoFormat('MMM YYYY'), 'start'], [$accepting['avatar']['subtitle'], $accepting['title_align']]);
        $refusing = $this->asUser($owner)->getJson('/api/v1/forms/offer.booking.refuse?record='.$booking->getKey())->assertOk()->json('data');
        $this->assertSame([$accepting['avatar'], $accepting['subtitle'], 'start'], [$refusing['avatar'], $refusing['subtitle'], $refusing['title_align']]);
        // Sous les dates, les voyageurs et le total (décision 2026-12-10-repondre-voyageurs-total).
        $booking->forceFill(['guests' => 2, 'total' => 135000, 'currency' => 'XAF'])->save();
        $summary = $this->asUser($owner)->getJson('/api/v1/forms/offer.booking.accept?record='.$booking->getKey())->json('data.subtitle');
        // Le total de la page de la réservation, caution comprise.
        $pageTotal = collect((new BookingResource($booking->fresh()))->resolve(request())['lines'])->firstWhere('key', 'total')['value'] ?? null;
        $this->assertNotNull($pageTotal);
        $this->assertSame('Séjour '.$booking->period('fr')."\n2 voyageurs · ".$pageTotal, $summary);
        $this->assertSame(['answer', 'acceptance_message'], array_column($accepting['fields'], 'name'));
        $this->assertSame(['POST', "/v1/bookings/{$booking->getKey()}/answer"], [$accepting['submit']['method'], $accepting['submit']['endpoint']]);

        // Le formulaire du refus : « refuser » déjà choisi, un message obligatoire ; « Refuser le séjour » dans la barre, le
        // client en tête, « Confirmer » en rouge (décision 2026-12-10-refuser-visite-titre).
        $fields = array_column($this->asUser($owner)->getJson('/api/v1/forms/offer.booking.refuse?record='.$booking->getKey())->assertOk()->json('data.fields'), null, 'name');
        $this->assertSame(['hidden', 'refuse'], [$fields['answer']['type'], $fields['answer']['default']]);
        $this->assertTrue($fields['refusal_message']['required']);
        $refusing = $this->asUser($owner)->getJson('/api/v1/forms/offer.booking.refuse?record='.$booking->getKey())->assertOk()->json('data');
        // Puis « Séjour » dans la barre, l'action sur le bouton (décision 2026-12-17-accepter-refuser-titre-type-offre).
        $this->assertSame(['Séjour', (string) $booking->user->display_name, null, 'Refuser le séjour', true], [$refusing['navigation_title'], $refusing['avatar']['name'], $refusing['title'], $refusing['submit']['label'] ?? $refusing['submit_label'] ?? null, $refusing['submit']['destructive'] ?? null]);
        // Sans message, le refus est rejeté.
        $this->asUser($owner)->postJson("/api/v1/bookings/{$booking->getKey()}/answer", ['answer' => 'refuse'])->assertUnprocessable()->assertJsonValidationErrors('refusal_message');

        // Un autre que le propriétaire : 404.
        $this->asUser($guest)->postJson("/api/v1/bookings/{$booking->getKey()}/answer", ['answer' => 'accept'])->assertNotFound();

        $this->asUser($owner)->postJson("/api/v1/bookings/{$booking->getKey()}/answer", ['answer' => 'refuse', 'refusal_message' => 'Déjà loué.'])->assertNoContent();
        $this->assertSame(BookingStatusEnum::REFUSED, $booking->fresh()->status);
        $this->assertSame('Déjà loué.', $booking->fresh()->refusal_message);
        Notification::assertSentTo($guest, BookingRequestRefused::class, fn (BookingRequestRefused $notification, array $channels): bool => $notification->step === BookingStepEnum::REFUSED && $channels === ['mail', SmsChannel::class]);

        // Plus en attente : plus de réponse possible, plus de boutons.
        $this->asUser($owner)->postJson("/api/v1/bookings/{$booking->getKey()}/answer", ['answer' => 'accept'])->assertForbidden();
        $this->asUser($owner)->postJson("/api/v1/bookings/{$booking->getKey()}/accept")->assertForbidden();
        // Refusée : plus dans le panneau du jour ; la carte de la liste, elle, n'a jamais de bouton
        // (décision 2026-11-22-demandes-carte-seule).
        $this->assertSame([], $this->asUser($owner)->getJson('/api/v1/lists/offer.bookings.received')->json('data.items.0.actions'));
    }

    public function test_my_bookings_show_when_an_accepted_one_starts(): void
    {
        // Décision 2026-12-02-reservations-echeance-avis.
        $guest = $this->member();
        $soon = Booking::factory()->for($this->home(true), 'offer')->for($guest)->status(BookingStatusEnum::ACCEPTED)
            ->create(['check_in' => today()->addDays(5), 'check_out' => today()->addDays(7)]);
        $tomorrow = Booking::factory()->for($this->home(true), 'offer')->for($guest)->status(BookingStatusEnum::ACCEPTED)
            ->create(['check_in' => today()->addDay(), 'check_out' => today()->addDays(3)]);
        $ongoing = Booking::factory()->for($this->home(true), 'offer')->for($guest)->status(BookingStatusEnum::ACCEPTED)
            ->create(['check_in' => today()->subDay(), 'check_out' => today()->addDays(2)]);
        $pending = Booking::factory()->for($this->home(true), 'offer')->for($guest)
            ->create(['check_in' => today()->addDays(5), 'check_out' => today()->addDays(7)]);
        $done = Booking::factory()->for($this->home(true), 'offer')->for($guest)->status(BookingStatusEnum::ACCEPTED)
            ->create(['check_in' => today()->subDays(5), 'check_out' => today()->subDays(2)]);

        // Aujourd'hui, à venir et passées (décisions 2026-12-10-periode-en-haut et 2026-12-10-periode-aujourd-hui).
        $items = fn (): Collection => collect(['today', 'upcoming', 'past'])->flatMap(fn (string $period): array => $this->asUser($guest)->getJson('/api/v1/lists/offer.bookings?filter[period]='.$period)->assertOk()->json('data.items'))->keyBy('id');
        // L'échéance d'une réservation acceptée, en pastille verte en bas de la carte (décision
        // 2026-12-02-reservations-echeance-pastille) ; rien pour une demande en attente ni une terminée.
        $when = fn (Booking $booking): array => array_map(fn (array $counter): array => [$counter['label'], $counter['tone'] ?? null, $counter['at_bottom'] ?? false], $items()[(string) $booking->getKey()]['counters']);
        // Arrivée, départ ou visite (décision 2026-12-12-pastille-echeance-hote-voyageur).
        // Sa couleur selon sa proximité : dans plusieurs jours, gris ; demain, orange ; en cours, vert (décision
        // 2026-12-17-echeance-couleurs).
        $this->assertSame([['Arrivée dans 5 jours', 'neutral', true]], $when($soon));
        $this->assertSame([['Arrivée demain', 'warning', true]], $when($tomorrow));
        $this->assertSame([['En cours', 'success', true]], $when($ongoing));
        $this->assertSame([], $when($pending));
        $this->assertSame([], $when($done));
        $accepted = fn (int $in, ?int $out, bool $visit = false): Booking => ($visit ? Booking::factory()->visit() : Booking::factory())
            ->for($this->home(true), 'offer')->for($guest)->status(BookingStatusEnum::ACCEPTED)
            ->create(['check_in' => today()->addDays($in), 'check_out' => $out === null ? null : today()->addDays($out)]);
        $this->assertSame('Arrivée aujourd’hui', $accepted(0, 2)->countdown('fr'));
        $this->assertSame('Départ aujourd’hui', $accepted(-2, 0)->countdown('fr'));
        $this->assertSame('Visite aujourd’hui', $accepted(0, null, true)->countdown('fr'));
        $this->assertSame('Visite demain', $accepted(1, null, true)->countdown('fr'));
        $this->assertSame('Visite dans 3 jours', $accepted(3, null, true)->countdown('fr'));
        // Leurs couleurs : aujourd'hui, demain et le départ en orange ; dans plusieurs jours, gris (décision
        // 2026-12-17-echeance-couleurs).
        $this->assertSame(['warning', 'warning', 'warning', 'warning', 'neutral'], [$accepted(0, 2)->countdownTone(), $accepted(-2, 0)->countdownTone(), $accepted(0, null, true)->countdownTone(), $accepted(1, null, true)->countdownTone(), $accepted(3, null, true)->countdownTone()]);

        // L'hôte : la même pastille, de la même couleur, en bas de la carte de « Réservations reçues ».
        $hostCard = collect($this->asUser($soon->offer->user)->getJson('/api/v1/lists/offer.bookings.received?filter[period]=upcoming')->assertOk()->json('data.items'))->firstWhere('id', (string) $soon->getKey());
        // Le statut d'abord, en pastille (décision 2026-12-12-statut-en-pastille-hote).
        $this->assertSame([['Acceptée', 'success', true], ['Arrivée dans 5 jours', 'neutral', true]], array_map(fn (array $counter): array => [$counter['label'], $counter['tone'] ?? null, $counter['at_bottom'] ?? false], $hostCard['counters']));
        $this->assertStringNotContainsString(' · ', (string) $items()[(string) $soon->getKey()]['highlight']);

        // « Laisser un avis » sur la carte du séjour passé, en panneau (décision 2026-12-12-laisser-un-avis-sur-les-cartes) ;
        // aucun sur les autres.
        $this->assertSame([['Laisser un avis', 'offer.review', (string) $done->getKey(), 'sheet']], array_map(fn (array $action): array => [$action['label'], $action['form']['form'] ?? null, (string) ($action['form']['record'] ?? ''), $action['opens_in'] ?? null], $items()[(string) $done->getKey()]['actions']));
        $this->assertSame([], $items()[(string) $soon->getKey()]['actions']);
    }

    public function test_an_accepted_booking_is_cancelled_up_to_48_hours_before_arrival(): void
    {
        // Décision 2026-12-02-annulation-48-heures.
        $this->travelTo(today()->setTime(10, 0));
        $guest = $this->member();
        $accepted = fn (int $days): Booking => Booking::factory()->for($this->home(true), 'offer')->for($guest)->status(BookingStatusEnum::ACCEPTED)
            ->create(['check_in' => today()->addDays($days), 'check_out' => today()->addDays($days + 2)]);
        $cancel = fn (Booking $booking) => $this->asUser($guest)->postJson("/api/v1/bookings/{$booking->getKey()}/cancel", ['message' => 'Empêchement.']);

        // Arrivée dans 3 jours (plus de 48 heures) : annulable.
        $cancel($accepted(3))->assertNoContent();
        // Arrivée après-demain, il est 10 h : moins de 48 heures avant le début du jour d'arrivée, refusé avec le délai.
        $soon = $accepted(2);
        $this->assertFalse($soon->isCancellable());
        $cancel($soon)->assertForbidden()->assertJsonPath('message', 'Une réservation acceptée ne peut plus être annulée à moins de 48 heures de l’arrivée.');
        // Une demande en attente, elle, s'annule toujours.
        $pending = Booking::factory()->for($this->home(true), 'offer')->for($guest)->create(['check_in' => today()->addDay(), 'check_out' => today()->addDays(3)]);
        $cancel($pending)->assertNoContent();

        // Réglé à 24 heures dans le back-office : l'arrivée d'après-demain redevient annulable.
        Setting::query()->firstOrCreate([])->update(['cancel_notice_hours' => 24]);
        $this->assertTrue($soon->fresh()->isCancellable());
        // À 0 : jusqu'à la veille ; le jour même, jamais.
        Setting::query()->firstOrCreate([])->update(['cancel_notice_hours' => 0]);
        $this->assertTrue($accepted(1)->isCancellable());
        $this->assertFalse($accepted(0)->isCancellable());
    }

    public function test_bookings_are_sorted_by_period_for_guest_and_host(): void
    {
        // Décision 2026-12-12-tri-par-periode (remplace 2026-12-02-reservations-tri-arrivee).
        $guest = $this->member();
        $make = fn (int $in, BookingStatusEnum $status = BookingStatusEnum::PENDING): Booking => Booking::factory()->for($this->home(true), 'offer')->for($guest)->status($status)
            ->create(['check_in' => today()->addDays($in), 'check_out' => today()->addDays($in + 2)]);
        $later = $make(20);
        $soon = $make(3, BookingStatusEnum::ACCEPTED);
        $cancelled = $make(5, BookingStatusEnum::CANCELLED);
        $done = $make(-10, BookingStatusEnum::ACCEPTED);
        $older = $make(-30, BookingStatusEnum::REFUSED);

        $ids = fn (string $query = ''): array => array_column($this->asUser($guest)->getJson('/api/v1/lists/offer.bookings'.$query)->assertOk()->json('data.items'), 'id');
        $keys = fn (Booking ...$bookings): array => array_map(fn (Booking $booking): string => (string) $booking->getKey(), $bookings);
        // « À venir » : la plus proche en tête, quel que soit le statut ; « Passées » : la plus récente en tête.
        $this->assertSame($keys($soon, $cancelled, $later), $ids());
        $this->assertSame($keys($done, $older), $ids('?filter[period]=past'));

        // L'hôte, de même : une visite du 17 après celle du 13, même demandée après.
        $owner = $soon->offer->user;
        $visit = fn (int $in): Booking => Booking::factory()->for($soon->offer)->for($this->member())->visit()->create(['check_in' => today()->addDays($in)]);
        $first = $visit(1);
        $second = $visit(5);
        $third = $visit(2);
        $host = fn (string $query): array => array_column($this->asUser($owner)->getJson('/api/v1/lists/offer.bookings.received'.$query)->assertOk()->json('data.items'), 'id');
        $this->assertSame($keys($first, $third, $soon, $second), $host('?filter[period]=upcoming&filter[offer]='.$soon->offer_id));

        // Au-delà d'une page (20), la suite garde l'ordre, sans doublon ni manque.
        $many = collect(range(1, 24))->map(fn (int $day): Booking => $visit(30 + $day));
        $all = [];
        $cursor = null;
        do {
            $page = $this->asUser($owner)->getJson('/api/v1/lists/offer.bookings.received?filter[period]=upcoming&filter[offer]='.$soon->offer_id.($cursor === null ? '' : '&cursor='.urlencode($cursor)))->assertOk()->json('data');
            $all = [...$all, ...array_column($page['items'], 'id')];
            $cursor = $page['next_cursor'] ?? null;
        } while ($cursor !== null);
        $this->assertSame([...$keys($first, $third, $soon, $second), ...$keys(...$many->all())], $all);
    }

    public function test_the_guest_follows_and_cancels_their_bookings(): void
    {
        $guest = $this->member();
        $pending = Booking::factory()->for($this->home(true), 'offer')->for($guest)->create();
        $started = Booking::factory()->for($this->home(true), 'offer')->for($guest)
            ->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today(), 'check_out' => today()->addDays(2)]);

        // Aujourd'hui et à venir (décision 2026-12-10-periode-aujourd-hui).
        $items = collect(['today', 'upcoming'])->flatMap(fn (string $period): array => $this->asUser($guest)->getJson('/api/v1/lists/offer.bookings?filter[period]='.$period)->assertOk()->json('data.items'))->keyBy('id');
        // Ni menu trois points ni cœur : « Annuler » est sur la page de la demande, l'offre est déjà réservée (décisions
        // 2026-11-22-reservations-coeur et 2026-12-02-reservations-carte-recentree).
        $this->assertFalse($this->asUser($guest)->getJson('/api/v1/lists/offer.bookings')->json('data.menu'));
        $this->assertSame([], $items[(string) $pending->getKey()]['actions']);
        $this->assertNull($items[(string) $pending->getKey()]['favorite']);
        $this->assertNull($items[(string) $pending->getKey()]['delete']);
        // La page de la demande (décision 2026-12-07-page-demande).
        $this->assertSame('/pages/booking.'.$pending->getKey(), $items[(string) $pending->getKey()]['link']);
        // Ni œil vers la fiche ni panneau des avis ; le titre de l'offre n'est pas un lien (décision
        // 2026-12-02-reservations-carte-recentree).
        $card = $items[(string) $pending->getKey()];
        $this->assertArrayNotHasKey('view_link', $card);
        $this->assertArrayNotHasKey('rating_panel', $card);
        $this->assertSame((string) $pending->offer->getTranslation('title', 'fr'), $card['subtitle']);
        $this->assertArrayNotHasKey('subtitle_link', $card);
        $this->assertArrayNotHasKey('title_link', $card);
        // Sa demande, reçue par le propriétaire et pas encore répondue : toujours la page de la demande (décision
        // 2026-12-07-page-demande), sa discussion s'ouvrant de là ; non lue chez le propriétaire, elle ne compte pas
        // parmi les siennes non lues.
        app(MessageService::class)->record(app(ConversationService::class)->for($pending, Conversation::TOPIC_BOOKING), $guest, 'requested', null, null, [$pending->offer->user]);
        $this->assertSame([], collect(['today', 'upcoming'])->flatMap(fn (string $period): array => $this->asUser($guest)->getJson('/api/v1/lists/offer.bookings?filter[period]='.$period)->json('data.items'))->keyBy('id')[(string) $pending->getKey()]['counters']);
        $this->travel(1)->minutes();
        // Avec une étape reçue, plus récente : toujours la page de la demande.
        $this->assertSame('/pages/booking.'.$pending->getKey(), collect(['today', 'upcoming'])->flatMap(fn (string $period): array => $this->asUser($guest)->getJson('/api/v1/lists/offer.bookings?filter[period]='.$period)->json('data.items'))->keyBy('id')[(string) $pending->getKey()]['link']);
        // Une étape non lue de sa conversation : le nombre en rond vert, plus en pastille de texte (décision
        // 2026-12-12-non-lus-en-rond-voyageur) ; lue : rien.
        $conversation = app(ConversationService::class)->for($pending, Conversation::TOPIC_BOOKING);
        app(MessageService::class)->record($conversation, $pending->offer->user, 'accepted', null, null, [$guest]);
        $card = collect(['today', 'upcoming'])->flatMap(fn (string $period): array => $this->asUser($guest)->getJson('/api/v1/lists/offer.bookings?filter[period]='.$period)->json('data.items'))->keyBy('id')[(string) $pending->getKey()];
        $this->assertSame([[], 1], [$card['counters'], $card['unread_count']]);
        app(MessageService::class)->markRead($conversation, $guest);
        $this->assertArrayNotHasKey('unread_count', collect(['today', 'upcoming'])->flatMap(fn (string $period): array => $this->asUser($guest)->getJson('/api/v1/lists/offer.bookings?filter[period]='.$period)->json('data.items'))->keyBy('id')[(string) $pending->getKey()]);
        // Acceptée et commencée : plus annulable, plus de « Annuler ».
        $this->assertNotContains('Annuler', array_column($items[(string) $started->getKey()]['actions'], 'label'));
        // En titre, la ligne du type ; dessous, le titre saisi puis la demande (décision 2026-11-21-cartes-titre-compose-en-tete).
        [$cardTitle, $cardLine] = OfferCardTitle::composedFirst($pending->offer, 'fr');
        $this->assertSame($cardTitle, $items[(string) $pending->getKey()]['title']);
        // Le sous-titre de l'accueil, le titre saisi ; en gras, les dates ; dessous, le type, les nuits, les voyageurs et
        // le total figé (décision 2026-12-02-reservations-carte-recentree).
        $this->assertSame($pending->offer->getTranslation('title', 'fr'), $items[(string) $pending->getKey()]['subtitle']);
        // « Séjour du … au … » (décision 2026-12-02-reservations-type-et-dates).
        $this->assertSame($pending->type->label().' '.$pending->period('fr'), $items[(string) $pending->getKey()]['highlight']);
        // Dessous, les voyageurs et le prix à l'unité, comme à l'accueil ; ni nuits ni total (décision
        // 2026-12-02-reservations-prix-unitaire).
        $detail = preg_replace('/[\x{00A0}\x{202F}]/u', ' ', (string) $items[(string) $pending->getKey()]['detail']);
        $this->assertStringEndsWith('45 000 FCFA / jour', $detail);
        $this->assertStringNotContainsString('nuit', $detail);
        $this->assertStringNotContainsString('/ jour', (string) $items[(string) $pending->getKey()]['highlight']);
        // Plus de note, même avec des avis : elle aide à choisir, pas à suivre une réservation.
        OfferReview::factory()->forOffer($pending->offer)->create(['rating' => 4]);
        $this->assertNull(collect(['today', 'upcoming'])->flatMap(fn (string $period): array => $this->asUser($guest)->getJson('/api/v1/lists/offer.bookings?filter[period]='.$period)->json('data.items'))->keyBy('id')[(string) $pending->getKey()]['rating']);
        // En titre : type de location et type de logement ; dessous le titre saisi, puis les dates (décisions
        // 2026-11-21-reservations-type-de-location-titre et 2026-11-21-cartes-titre-compose-en-tete).
        $this->assertSame('Location meublée · Studio', $items[(string) $pending->getKey()]['title']);
        // La ville sur la ligne du type (décision 2026-11-21-reservations-ville-ligne-du-type).
        $pending->offer->offerAddress()->create(['address_id' => Address::factory()->create(['city' => 'Douala'])->getKey()]);
        $card = collect(['today', 'upcoming'])->flatMap(fn (string $period): array => $this->asUser($guest)->getJson('/api/v1/lists/offer.bookings?filter[period]='.$period)->json('data.items'))->keyBy('id')[(string) $pending->getKey()];
        $this->assertSame('Location meublée · Studio · Douala', $card['title']);
        $this->assertSame($pending->offer->getTranslation('title', 'fr'), $card['subtitle']);
        // Le statut sur la photo, sans texte avant (décisions 2026-11-21-reservations-statut-coeur et
        // 2026-12-08-cartes-sans-texte-avant-statut).
        // En haut à gauche de la photo, le haut à droite au rond vert des non lus (décision
        // 2026-12-12-statut-a-gauche-non-lus-a-droite).
        $this->assertSame(['label' => 'En attente', 'tone' => 'warning', 'on_image' => true, 'position' => 'left'], $items[(string) $pending->getKey()]['tag']);
        $this->assertArrayNotHasKey('tag_text', $items[(string) $pending->getKey()]);
        // Le nombre, sous les filtres, filtres compris (décision 2026-11-22-listes-nombre-en-tete).
        // Ouverte sur « Aujourd'hui » : celle qui commence aujourd'hui (décision 2026-12-10-periode-aujourd-hui).
        // Le titre dit la période (décision 2026-12-11-titres-par-periode).
        $this->assertSame("1 réservation aujourd'hui", $this->asUser($guest)->getJson('/api/v1/lists/offer.bookings')->json('data.heading.title'));
        $this->assertSame('1 réservation à venir', $this->asUser($guest)->getJson('/api/v1/lists/offer.bookings?filter[period]=upcoming&filter[status][]=pending')->json('data.heading.title'));

        $this->asUser($guest)->postJson("/api/v1/bookings/{$pending->getKey()}/cancel", ['message' => 'Empêchement.'])->assertNoContent();
        $this->assertSame(BookingStatusEnum::CANCELLED, $pending->fresh()->status);
        Notification::assertSentTo($pending->offer->user, BookingRequestCancelled::class, fn (BookingRequestCancelled $notification): bool => $notification->step === BookingStepEnum::CANCELLED);

        $this->asUser($guest)->postJson("/api/v1/bookings/{$started->getKey()}/cancel", ['message' => 'Empêchement.'])->assertForbidden();
        $this->asUser($this->member())->postJson("/api/v1/bookings/{$started->getKey()}/cancel")->assertNotFound();
    }

    public function test_no_mail_or_sms_to_an_unverified_address_or_number(): void
    {
        $owner = $this->member(['email_verified_at' => null, 'phone' => '+237690000003', 'phone_verified_at' => null]);
        $offer = $this->home(true, $owner);

        $this->asUser($this->member())->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $this->stay())->assertNoContent();

        // Ni e-mail ni SMS : aucune alerte, l'étape non lue de la conversation de la demande seulement (décision
        // 2026-12-09-contrat-sans-notifications : plus d'onglet « Notifications »).
        Notification::assertNotSentTo($owner, BookingRequestReceived::class);
        $conversation = Booking::query()->sole()->conversation(Conversation::TOPIC_BOOKING);
        $this->assertSame('requested', $conversation->messages()->sole()->event);
        $this->assertSame(1, (int) $conversation->participants()->newPivotQuery()->where('user_id', $owner->getKey())->value('unread_count'));
    }

    public function test_requests_and_my_bookings_filter_stays_and_visits(): void
    {
        // Décision 2026-12-05-filtre-sejour-visite : « Séjour ou visite » dans « Demandes » (sans logement choisi) et
        // « Mes réservations ».
        $owner = $this->member();
        $guest = $this->member();
        $furnished = $this->home(true, $owner);
        $unfurnished = $this->home(false, $owner);
        $stay = Booking::factory()->for($furnished)->for($guest)->create(['type' => BookingTypeEnum::STAY]);
        $visit = Booking::factory()->for($unfurnished)->for($guest)->create(['type' => BookingTypeEnum::VISIT]);
        $ids = fn (User $user, string $list, string $query = ''): array => array_column($this->asUser($user)->getJson("/api/v1/lists/{$list}{$query}")->assertOk()->json('data.items'), 'id');

        foreach ([[$owner, 'offer.bookings.received'], [$guest, 'offer.bookings']] as [$user, $list]) {
            $field = collect($this->asUser($user)->getJson("/api/v1/lists/{$list}")->json('data.filters'))->firstWhere('name', 'booking_type');
            $this->assertSame(['Séjour ou visite', 'segmented', 'any'], [$field['label'], $field['type'], $field['default']]);
            $this->assertSame(['any' => 'Tous', 'stay' => 'Séjour', 'visit' => 'Visite'], array_column($field['options'], 'label', 'value'));
            $this->assertSame([(string) $stay->getKey()], $ids($user, $list, '?filter[booking_type]=stay'));
            $this->assertSame([(string) $visit->getKey()], $ids($user, $list, '?filter[booking_type]=visit'));
            $this->assertCount(2, $ids($user, $list, '?filter[booking_type]=any'));
        }
        // Pas de « Type de location » dans les réservations reçues (décision 2026-12-06-reservations-sans-type-location).
        $this->assertNull(collect($this->asUser($owner)->getJson("/api/v1/lists/offer.bookings.received?filter[offer]={$furnished->getKey()}")->json('data.filters'))->firstWhere('name', 'rental_type'));
        // Toujours montré, logement choisi compris : une meublée reçoit séjours et visites (décision 2026-12-06-contrat-vente).
        $field = collect($this->asUser($owner)->getJson('/api/v1/lists/offer.bookings.received')->json('data.filters'))->firstWhere('name', 'booking_type');
        $this->assertNull($field['visible_when']);
    }

    public function test_accepting_from_the_card_and_the_counter_of_each_home(): void
    {
        // Décision 2026-11-19-contrat-reservations-logements-profil.
        $offer = $this->home(true);
        $owner = $offer->user;
        $other = $this->home(true, $owner);
        $first = Booking::factory()->for($offer)->create(['message' => "Bonjour,\n je viens   pour le travail."]);
        Booking::factory()->for($offer)->create(['message' => null, 'check_in' => today()->addDays(20), 'check_out' => today()->addDays(22)]);
        Booking::factory()->for($other)->status(BookingStatusEnum::REFUSED)->create();

        // Le compteur des demandes en attente, sur la carte du logement.
        $items = collect($this->asUser($owner)->getJson('/api/v1/lists/offer.mine')->json('data.items'))->keyBy('id');
        // Il ouvre « Demandes reçues » de ce logement (décision 2026-12-09-contrat-sans-notifications), la liste de la page
        // de l'offre (décision 2026-12-12-listes-de-la-page-offre).
        $this->assertSame([
            // « 2 en attente » (décision 2026-12-12-en-attente-en-cours).
            'label' => '2 en attente',
            'list' => 'offer.space.bookings',
            'filter' => ['offer' => (string) $offer->getKey(), 'status' => ['pending']],
            'link' => null,
            // Orange, comme « En attente » (décision 2026-11-21-pastille-demandes-en-attente), en bas de la carte : le statut
            // reste sur la photo (décision 2026-12-02-demandes-en-bas-de-carte).
            'tone' => 'warning',
            'at_bottom' => true,
        ], $items[(string) $offer->getKey()]['counter']);
        // Une réservation en cours aujourd'hui : « 1 en cours », en vert, vers celles d'aujourd'hui ; les deux sous
        // « Réservations » de la page de l'offre (décision 2026-12-12-en-attente-en-cours).
        $guestNow = $this->member();
        $ongoingBooking = Booking::factory()->for($offer)->for($guestNow)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->subDay(), 'check_out' => today()->addDay()]);
        $now = collect($this->asUser($owner)->getJson('/api/v1/lists/offer.mine')->json('data.items'))->keyBy('id')[(string) $offer->getKey()];
        $this->assertSame([['2 en attente', 'warning'], ['1 en cours', 'success']], array_map(fn (array $counter): array => [$counter['label'], $counter['tone']], array_slice($now['counters'], 0, 2)));
        $this->assertSame(['offer' => (string) $offer->getKey(), 'period' => 'today', 'status' => ['accepted']], $now['counters'][1]['filter']);
        $bookingsLink = collect($this->asUser($owner)->getJson('/api/v1/auth/me/menu/offer.'.$offer->getKey())->json('data'))->firstWhere('key', 'bookings');
        $this->assertSame('2 en attente · 1 en cours', $bookingsLink['description']);
        // La suite du test sans elle : la liste s'ouvrirait sur « Aujourd'hui ».
        $ongoingBooking->delete();
        $this->assertNull($items[(string) $other->getKey()]['counter']);
        // Le même, premier de la liste des compteurs (décision 2026-11-21-compteur-non-lues).
        $this->assertSame($items[(string) $offer->getKey()]['counter'], $items[(string) $offer->getKey()]['counters'][0]);

        // Ouvert depuis le compteur : les demandes de ce logement, titrées par lui.
        $requests = $this->asUser($owner)->getJson("/api/v1/lists/offer.bookings.received?filter[offer]={$offer->getKey()}&filter[status][]=pending")->json('data');
        // Titrée « Demandes » ; sous les filtres, le titre du logement et sa ligne du type ; sans logement, pas
        // d'intitulé ; sans recherche ; filtres : statut, période, logement caché (décisions
        // 2026-11-21-demandes-titre-sous-filtres et 2026-11-21-demandes-d-une-offre).
        // Le titre du logement dans la barre du haut (décision 2026-11-21-demandes-titre-logement-barre) ; sous les
        // filtres, le nombre de demandes, filtres compris, sans la ligne du type (décision 2026-11-21-demandes-nombre).
        // Depuis la page de l'offre : « Réservations », et le titre par période comme la liste de toutes ses offres
        // (décisions 2026-12-05-page-offre-reservations-abonnement et 2026-12-11-reservations-d-une-offre-comme-la-liste).
        // Le titre de la page, le nom du lien qui l'ouvre : « Réservations reçues » ; depuis la page d'une offre,
        // « Réservations » (décision 2026-12-12-titre-reservations-recues).
        $this->assertSame('Réservations reçues', $requests['title']);
        $list = $this->asUser($owner)->getJson("/api/v1/lists/offer.space.bookings?filter[offer]={$offer->getKey()}")->json('data');
        // « Réservations », et dessous le titre de l'offre.
        $this->assertSame(['Réservations', $offer->getTranslation('title', 'fr')], [$list['title'], $list['subtitle']]);
        $this->assertSame(['title' => '2 réservations à venir', 'subtitle' => null], $requests['heading']);
        // Vide : pas de titre, le texte de liste vide seul (décision 2026-12-11-liste-vide-sans-doublon).
        $none = $this->asUser($owner)->getJson("/api/v1/lists/offer.bookings.received?filter[offer]={$offer->getKey()}&filter[status][]=refused")->json('data');
        $this->assertSame([null, "Aucune réservation reçue pour l'instant."], [$none['heading'], $none['empty']]);
        $all = $this->asUser($owner)->getJson('/api/v1/lists/offer.bookings.received')->json('data');
        // « À venir », toutes les réservations à venir, quel que soit leur statut (décision 2026-12-10-periodes-par-date).
        $this->assertSame(['Réservations reçues', '3 réservations à venir'], [$all['title'], $all['heading']['title']]);
        // Une recherche sur le nom du membre seul, comptée dans le nombre (décision 2026-11-21-demandes-recherche-nom).
        $this->assertSame('Rechercher…', $requests['search']);
        $this->assertSame([], $this->asUser($owner)->getJson("/api/v1/lists/offer.bookings.received?filter[offer]={$offer->getKey()}&search=travail")->json('data.items'));
        $found = $this->asUser($owner)->getJson("/api/v1/lists/offer.bookings.received?filter[offer]={$offer->getKey()}&search=".urlencode((string) $first->user->last_name))->json('data');
        $this->assertContains((string) $first->getKey(), array_column($found['items'], 'id'));
        $this->assertStringEndsWith(count($found['items']) === 1 ? ' réservation à venir' : ' réservations à venir', $found['heading']['title']);
        // La période, puis le statut (décision 2026-12-10-periode-aujourd-hui) ; plus de « À répondre ».
        $this->assertSame(['period', 'status', 'booking_type', 'offer'], array_column($requests['filters'], 'name'));
        $this->assertSame(['today', 'upcoming', 'past'], array_column(collect($requests['filters'])->firstWhere('name', 'period')['options'], 'value'));
        // Depuis la page d'une offre : la liste « Réservations reçues », l'offre en filtre caché, ni visible ni effaçable
        // (décision 2026-12-12-reservations-d-une-offre-liste-recues).
        $this->assertSame('hidden', collect($requests['filters'])->keyBy('name')['offer']['type']);
        // Une offre sans réservation : sa valeur acceptée, sa liste vide et non celle de toutes ses offres.
        $empty = Offer::factory()->for($owner, 'user')->create(['status' => 'published']);
        $this->assertSame([], $this->asUser($owner)->getJson("/api/v1/lists/offer.bookings.received?filter[offer]={$empty->getKey()}&filter[period]=upcoming")->json('data.items'));
        // Sans offre : « Offre », ses offres réservées, en liste déroulante toujours visible (décision
        // 2026-12-08-filtre-offre-reservations).
        $offerFilter = collect($this->asUser($owner)->getJson('/api/v1/lists/offer.bookings.received')->json('data.filters'))->keyBy('name')['offer'];
        $this->assertSame(['Annonce', 'select', true], [$offerFilter['label'], $offerFilter['type'], $offerFilter['searchable']]);
        $this->assertContains((string) $offer->getKey(), array_column($offerFilter['options'], 'value'));
        $this->assertSame([], array_diff(array_column($offerFilter['options'], 'value'), Offer::query()->where('user_id', $owner->getKey())->whereHas('bookings')->pluck('id')->map(fn ($id) => (string) $id)->all()));
        $this->assertNull($offerFilter['visible_when'] ?? null);
        $this->assertCount(2, $requests['items']);
        // Le dernier message, sa première ligne ; sans message, rien (décision 2026-11-22-demandes-dernier-message).
        $quotes = collect($requests['items'])->pluck('quote', 'id');
        $this->assertSame('Bonjour,', $quotes[(string) $first->getKey()]);
        $this->assertNull($quotes->except((string) $first->getKey())->first());

        // Accepter d'un geste ; un autre que le propriétaire : 404.
        $this->asUser($this->member())->postJson("/api/v1/bookings/{$first->getKey()}/accept")->assertNotFound();
        $this->asUser($owner)->postJson("/api/v1/bookings/{$first->getKey()}/accept")->assertNoContent();
        $this->assertSame(BookingStatusEnum::ACCEPTED, $first->fresh()->status);
        Notification::assertSentTo($first->user, BookingRequestAccepted::class, fn (BookingRequestAccepted $notification): bool => $notification->step === BookingStepEnum::ACCEPTED);
        $this->assertSame('1 en attente', collect($this->asUser($owner)->getJson('/api/v1/lists/offer.mine')->json('data.items'))->keyBy('id')[(string) $offer->getKey()]['counter']['label']);
    }

    public function test_each_home_card_counts_its_unread_notifications_a_request_counting_as_one(): void
    {
        // Décision 2026-11-21-compteur-non-lues.
        $offer = $this->home(true);
        $owner = $offer->user;
        $other = $this->home(true, $owner);
        $notify = function (Booking $booking, bool $read, ?User $to = null) use ($owner): void {
            // Dans sa conversation, une étape non lue pour lui (chantier 2026-12-08-conversations).
            $conversation = app(ConversationService::class)->for($booking, Conversation::TOPIC_BOOKING);
            app(MessageService::class)->record($conversation, null, 'updated', null, null, [$to ?? $owner]);
            if ($read) {
                app(MessageService::class)->markRead($conversation, $to ?? $owner);
            }
        };
        $first = Booking::factory()->for($offer)->create();
        $second = Booking::factory()->for($offer)->create(['check_in' => today()->addDays(20), 'check_out' => today()->addDays(22)]);
        $read = Booking::factory()->for($offer)->create(['check_in' => today()->addDays(30), 'check_out' => today()->addDays(32)]);
        $accepted = Booking::factory()->for($offer)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays(40), 'check_out' => today()->addDays(42)]);
        // Deux étapes non lues d'une même demande, une autre en attente non lue, une acceptée non lue : 3,
        // quel que soit le statut (décision 2026-11-21-compteur-non-lues-sans-statut).
        $notify($first, false);
        $notify($first, false);
        $notify($second, false);
        $notify($accepted, false);
        // Lue : pas comptée.
        $notify($read, true);
        $notify(Booking::factory()->for($other)->status(BookingStatusEnum::REFUSED)->create(), true);
        // Celles d'un autre membre ne comptent pas.
        $notify($first, false, $this->member());
        // Un message d'un visiteur sur l'offre, non lu : sa conversation compte aussi (décision
        // 2026-12-09-conversation-par-pages-et-mes-offres).
        $exchange = OfferQuestion::query()->create(['offer_id' => $offer->getKey(), 'user_id' => $this->member()->getKey()]);
        app(MessageService::class)->send(app(ConversationService::class)->for($exchange, Conversation::TOPIC_QUESTION), $exchange->user, 'Encore libre ?', alert: false);

        $items = collect($this->asUser($owner)->getJson('/api/v1/lists/offer.mine')->json('data.items'))->keyBy('id');
        // Ses messages non lus sur ce logement, quel que soit le statut (2 + 1 + 1 + 1), en rond vert, plus en pastille de
        // texte (décisions 2026-12-12-message-non-lu et 2026-12-12-mes-offres-non-lus-en-rond).
        $this->assertSame([1, 5], [count($items[(string) $offer->getKey()]['counters']), $items[(string) $offer->getKey()]['unread_count']]);
        $this->assertSame([], $items[(string) $other->getKey()]['counters']);

        // Dans « Demandes » du logement, plus de pastille des non lues (décision 2026-11-22-demandes-sans-pastille-non-lues).
        $cards = collect($this->asUser($owner)->getJson("/api/v1/lists/offer.bookings.received?filter[offer]={$offer->getKey()}")->json('data.items'))->keyBy('id');
        $firstCard = $cards[(string) $first->getKey()];
        // En bas, seulement son statut, en pastille (décision 2026-12-12-statut-en-pastille-hote).
        $this->assertSame(['En attente'], array_column($firstCard['counters'], 'label'));
        // À la place, le nombre en pastille à droite du message (décision 2026-11-22-demandes-pastille-nombre-message).
        $this->assertSame(2, $firstCard['unread_count']);
        $this->assertSame(1, $cards[(string) $second->getKey()]['unread_count']);
        $this->assertArrayNotHasKey('unread_count', $cards[(string) $read->getKey()]);
        // Sans fil encore : la date de la réservation sous le nom (décision 2026-12-12-date-sous-le-nom-toujours).
        $silent = Booking::factory()->for($offer)->create(['check_in' => today()->addDays(50), 'check_out' => today()->addDays(52)]);
        $silentCard = collect($this->asUser($owner)->getJson("/api/v1/lists/offer.space.bookings?filter[offer]={$offer->getKey()}&filter[period]=upcoming")->json('data.items'))->firstWhere('id', (string) $silent->getKey());
        $this->assertSame($silent->created_at->toIso8601String(), $silentCard['date']);
        // La page de la demande (décision 2026-12-07-page-demande).
        $this->assertSame('/pages/booking.'.$first->getKey(), $firstCard['link']);

        // Le dernier message du fil, d'un côté ou de l'autre, sa première ligne (décision 2026-11-22-demandes-dernier-message).
        app(MessageService::class)->send(app(ConversationService::class)->for($second, Conversation::TOPIC_BOOKING), $second->user, "Arrivée vers 18 h.\nMerci !", [], alert: false);
        $cards = collect($this->asUser($owner)->getJson("/api/v1/lists/offer.bookings.received?filter[offer]={$offer->getKey()}")->json('data.items'))->keyBy('id');
        $this->assertSame('Arrivée vers 18 h.', $cards[(string) $second->getKey()]['quote']);
        // La date de sa dernière notification (décision 2026-11-22-demandes-date-derniere-notification) ; sans, rien.
        $this->assertNotNull($cards[(string) $first->getKey()]['date'] ?? null);
        $this->assertSame(Carbon::parse($cards[(string) $first->getKey()]['date'])->toIso8601String(), $cards[(string) $first->getKey()]['date']);
    }

    public function test_the_messages_tab_of_my_offers_lists_the_conversations_of_my_offers_with_a_dot(): void
    {
        // « Messages » de la barre de « Mes offres » : la liste `offer.messages`, les conversations des demandes et des
        // messages sur ses offres, un point dès une non lue (décision 2026-12-09-sans-notifications-execution).
        $offer = $this->home(true);
        $owner = $offer->user;
        $request = Booking::factory()->for($offer)->create();
        $requestConversation = app(ConversationService::class)->for($request, Conversation::TOPIC_BOOKING);
        app(MessageService::class)->record($requestConversation, $request->user, 'requested', null, null, [$owner]);
        $exchange = OfferQuestion::query()->create(['offer_id' => $offer->getKey(), 'user_id' => $this->member()->getKey()]);
        $exchangeConversation = app(ConversationService::class)->for($exchange, Conversation::TOPIC_QUESTION);
        app(MessageService::class)->send($exchangeConversation, $exchange->user, 'Encore libre ?', alert: false);
        // Sa propre demande chez un autre : pas dans « Messages » de ses offres.
        $own = Booking::factory()->for($this->home(true))->for($owner)->create();
        $ownConversation = app(ConversationService::class)->for($own, Conversation::TOPIC_BOOKING);
        app(MessageService::class)->record($ownConversation, $own->offer->user, 'accepted', null, null, [$owner]);
        $tab = fn (): array => collect($this->asUser($owner)->getJson('/api/v1/lists/offer.mine')->assertOk()->json('data.section_tabs'))->firstWhere('key', 'messages');

        $this->assertSame(['offer.messages', true], [$tab()['list'], $tab()['dot']]);
        $links = array_column($this->asUser($owner)->getJson('/api/v1/lists/offer.messages')->assertOk()->json('data.items'), 'link');
        $this->assertEqualsCanonicalizing(['/conversations/'.$requestConversation->uuid, '/conversations/'.$exchangeConversation->uuid], $links);
        // « Concerne » fixé à « Offres » et caché, même sans filtre ; leurs sujets proposés (« dans mes offres -> messages
        // on affiche le filtre concerne pourtant on est dans les offres »).
        // L'onglet ne sert pas de filtre : changer d'onglet n'efface pas ceux choisis. Les sujets, seulement ceux des offres,
        // ne dépendent pas de « Concerne » (« s'assurer que les filtres ne sont pas partagés alors qu'ils ne devraient pas »).
        $this->assertSame([], $tab()['filter']);
        $filters = collect($this->asUser($owner)->getJson('/api/v1/lists/offer.messages')->json('data.filters'))->keyBy('name');
        $this->assertSame(['hidden', 'chips'], [$filters['about']['type'], $filters['topic']['type']]);
        $this->assertSame(['offers'], array_values(array_unique(array_column($filters['topic']['options'], 'parent'))));
        $this->assertSame([null, null], [$filters['topic']['visible_when'], $filters['topic']['depends_on']]);
        // Un « Concerne » posé à la main ne fait pas sortir de ses offres.
        $this->assertEqualsCanonicalizing($links, array_column($this->asUser($owner)->getJson('/api/v1/lists/offer.messages?filter[about]=partners')->json('data.items'), 'link'));

        // Lues toutes deux : plus de point, même avec sa propre demande non lue.
        app(MessageService::class)->markRead($requestConversation, $owner);
        app(MessageService::class)->markRead($exchangeConversation, $owner);
        $this->assertFalse($tab()['dot']);
        // Sans offre : une liste vide.
        $this->assertSame([], $this->asUser($this->member())->getJson('/api/v1/lists/offer.messages')->assertOk()->json('data.items'));
    }

    public function test_my_bookings_are_filtered_by_status_city_and_offer_types_with_a_search_button(): void
    {
        $guest = $this->member();
        $pending = Booking::factory()->for($this->home(true), 'offer')->for($guest)->create();
        $upcoming = Booking::factory()->for($this->home(true), 'offer')->for($guest)->status(BookingStatusEnum::ACCEPTED)->create();
        $refused = Booking::factory()->for($this->home(false), 'offer')->for($guest)->visit()->status(BookingStatusEnum::REFUSED)->create();
        $ids = fn (string $query = ''): array => array_column($this->asUser($guest)->getJson('/api/v1/lists/offer.bookings'.$query)->json('data.items'), 'id');

        $data = $this->asUser($guest)->getJson('/api/v1/lists/offer.bookings')->json('data');
        // Pas de bouton « Rechercher une offre » en bas (décision 2026-12-01-reservations-sans-recherche).
        $this->assertNull($data['footer']);
        // Décision 2026-11-21-reservations-filtre-statut : le statut réel, puis la période, en listes déroulantes.
        $cancelled = Booking::factory()->for($this->home(true), 'offer')->for($guest)->status(BookingStatusEnum::CANCELLED)->create();
        $filters = collect($data['filters'])->keyBy('name');
        // La région avant la ville (décision 2026-11-25-region-de-l-adresse).
        $this->assertSame(['period', 'status', 'booking_type', 'property_type', 'rental_type', 'region', 'city', 'offer'], $filters->keys()->all());
        // Décision 2026-11-21-reservations-filtre-logement : les logements qu'il a demandés, par leur titre.
        $this->assertSame(['Annonce', 'select', true], [$filters['offer']['label'], $filters['offer']['type'], $filters['offer']['searchable']]);
        $this->assertSame(array_map('strval', [$pending->offer_id, $upcoming->offer_id, $refused->offer_id]), array_column($filters['offer']['options'], 'value'));
        // Chaque logement avec sa photo devant son titre ; sans photo, pas d'image (décision 2026-11-27-select-images).
        $this->assertArrayNotHasKey('image', $filters['offer']['options'][0]);
        Storage::fake('public');
        $pending->offer->addMedia(UploadedFile::fake()->image('salon.jpg'))->toMediaCollection(Offer::PHOTOS);
        $photos = collect($this->asUser($guest)->getJson('/api/v1/lists/offer.bookings')->json('data.filters'))->keyBy('name')['offer']['options'];
        $this->assertStringContainsString('salon', (string) collect($photos)->firstWhere('value', (string) $pending->offer_id)['image']);
        $this->assertArrayNotHasKey('image', $filters['status']['options'][0]);
        $this->assertArrayNotHasKey('image', $filters['status']['options'][0]);
        // L'offre se choisit même sans région (décision 2026-12-08-filtre-offre-reservations).
        $this->assertSame([(string) $upcoming->getKey()], $ids('?filter[offer]='.$upcoming->offer_id));
        $there = Booking::factory()->for(Offer::factory()->at(Address::factory()->for(Country::query()->where('code', 'CM')->sole())->create(['city' => 'Douala']))->create(['status' => 'published']), 'offer')->for($guest)->create();
        $this->assertSame([(string) $there->getKey()], $ids('?filter[region][]='.$there->offer->address->region_id.'&filter[offer]='.$there->offer_id));
        $there->delete();
        // La ville, seulement une région choisie (décision 2026-11-26-ville-et-logement-apres-region) ; l'offre, toujours.
        $this->assertSame(array_column($filters['region']['options'], 'value'), $filters['city']['visible_when']['values']);
        $this->assertNull($filters['offer']['visible_when'] ?? null);
        // En puces (décision 2026-11-26-reservations-filtres-en-puces).
        $this->assertSame(['Statut', 'chips'], [$filters['status']['label'], $filters['status']['type']]);
        // Tous les statuts, quelle que soit la période (décision 2026-12-10-periodes-par-date).
        $this->assertSame(['En attente', 'Acceptée', 'Refusée', 'Annulée', 'Terminée', 'Expirée'], array_column($filters['status']['options'], 'label'));
        // La période en boutons au-dessus de la recherche, en premier (décision 2026-12-10-periode-en-haut).
        $this->assertSame(['Période', 'segmented', 'top', 'upcoming'], [$filters['period']['label'], $filters['period']['type'], $filters['period']['placement'] ?? null, $filters['period']['default']]);
        $this->assertSame(['today', 'upcoming', 'past'], array_column($filters['period']['options'], 'value'));
        $this->assertSame('period', $filters->keys()->first());

        $this->assertSame([(string) $pending->getKey()], $ids('?filter[status][]=pending'));
        $this->assertSame([(string) $upcoming->getKey()], $ids('?filter[status][]=accepted'));
        $this->assertSame([(string) $refused->getKey()], $ids('?filter[status][]=refused'));
        // Plusieurs statuts : les demandes de l'un d'eux (décision 2026-11-26-reservations-filtres-en-puces).
        $this->assertEqualsCanonicalizing([(string) $pending->getKey(), (string) $refused->getKey()], $ids('?filter[status][]=pending&filter[status][]=refused'));
        $this->assertSame([(string) $cancelled->getKey()], $ids('?filter[status][]=cancelled'));
        // Tous les statuts sous « Passées » aussi (décision 2026-12-10-periodes-par-date).
        $statusOf = fn (string $period): ?array => collect($this->asUser($guest)->getJson('/api/v1/lists/offer.bookings?filter[period]='.$period)->json('data.filters'))->firstWhere('name', 'status');
        $this->assertCount(6, $statusOf('past')['options']);
        // Le statut affiché (décision 2026-12-02-filtre-statut-reel) : acceptée et passée, elle est « Terminée », pas
        // « Acceptée », même encore enregistrée acceptée ; en attente et passée, « Expirée ».
        $done = Booking::factory()->for($this->home(true), 'offer')->for($guest)->status(BookingStatusEnum::ACCEPTED)
            ->create(['check_in' => today()->subDays(6), 'check_out' => today()->subDays(3)]);
        $late = Booking::factory()->for($this->home(true), 'offer')->for($guest)
            ->create(['check_in' => today()->subDays(6), 'check_out' => today()->subDays(3)]);
        $this->assertSame([(string) $upcoming->getKey()], $ids('?filter[status][]=accepted'));
        $this->assertSame([(string) $done->getKey()], $ids('?filter[status][]=completed&filter[period]=past'));
        $this->assertSame([(string) $late->getKey()], $ids('?filter[status][]=expired&filter[period]=past'));
        $this->assertSame([(string) $pending->getKey()], $ids('?filter[status][]=pending'));
        $done->delete();
        $late->delete();
        // Décision 2026-11-21-reservations-filtre-type : les types réels de l'offre, plus séjour / visite.
        // « Type » (décision 2026-11-25-libelle-type).
        $this->assertSame(['Bien', 'chips'], [$filters['property_type']['label'], $filters['property_type']['type']]);
        $this->assertSame(['apartment', 'house', 'studio', 'room', 'land'], array_column($filters['property_type']['options'], 'value'));
        $this->assertSame(['Transaction', 'chips'], [$filters['rental_type']['label'], $filters['rental_type']['type']]);
        $house = $this->home(true);
        $house->update(['details' => [...$house->details, 'property_type' => 'house']]);
        $inHouse = Booking::factory()->for($house, 'offer')->for($guest)->create();
        $house->delete();
        $this->assertSame([(string) $inHouse->getKey()], $ids('?filter[property_type][]=house'));
        $this->assertSame([(string) $refused->getKey()], $ids('?filter[rental_type][]=long_term'));
        $this->assertSame([], $ids('?filter[property_type][]=house&filter[rental_type][]=long_term'));
        $this->assertCount(5, $ids('?filter[type]=visit'));
    }

    public function test_my_bookings_period_follows_the_dates_only(): void
    {
        // Décision 2026-11-21-reservations-periode-dates : quel que soit le statut.
        $guest = $this->member();
        $offer = $this->home(true);
        $make = fn (int $in, ?int $out, BookingStatusEnum $status = BookingStatusEnum::ACCEPTED): string => (string) Booking::factory()->for($offer)->for($guest)->status($status)
            ->create(['check_in' => today()->addDays($in), 'check_out' => $out === null ? null : today()->addDays($out)])->getKey();
        $future = $make(5, 7, BookingStatusEnum::CANCELLED);
        $ongoing = $make(-1, 2);
        $leavingToday = $make(-3, 0);
        $arrivingToday = $make(0, 3);
        $done = $make(-6, -2, BookingStatusEnum::PENDING);
        // Une visite : de sa première à sa dernière date proposée.
        $visit = (string) Booking::factory()->for($this->home(false))->for($guest)->visit()->create(['check_in' => today()->addDays(3), 'check_out' => today()->subDay()])->getKey();
        $ids = fn (string $period): array => collect($this->asUser($guest)->getJson("/api/v1/lists/offer.bookings?filter[period]={$period}")->json('data.items'))->pluck('id')->sort()->values()->all();
        $sorted = fn (string ...$keys): array => collect($keys)->sort()->values()->all();

        $filter = collect($this->asUser($guest)->getJson('/api/v1/lists/offer.bookings')->json('data.filters'))->firstWhere('name', 'period');
        // Il s'en passe aujourd'hui : ouverte sur « Aujourd'hui » (décision 2026-12-10-periode-aujourd-hui).
        $this->assertSame(["Aujourd'hui", 'À venir', 'Passées', 'today'], [...array_column($filter['options'], 'label'), $filter['default']]);
        // Aujourd'hui : celles qui couvrent ce jour, de l'arrivée au départ compris (une visite de sa première à sa dernière
        // date) ; à venir : celles qui commencent après ; quel que soit le statut (décision 2026-12-10-periodes-par-date).
        $this->assertSame($sorted($ongoing, $leavingToday, $arrivingToday, $visit), $ids('today'));
        $this->assertSame([$future], $ids('upcoming'));
        $this->assertSame([$done], $ids('past'));

    }

    public function test_my_homes_are_filtered_like_the_home_plus_their_status(): void
    {
        $owner = $this->member();
        $draft = $this->home(true, $owner);
        $draft->update(['status' => 'draft']);
        $this->home(true, $owner);

        $data = $this->asUser($owner)->getJson('/api/v1/lists/offer.mine')->json('data');
        $this->assertSame('status', $data['filters'][0]['name']);
        // En titre, le titre saisi ; dessous, la ligne du type (décision 2026-12-12-mes-offres-titre-saisi-en-tete).
        $card = collect($data['items'])->firstWhere('id', (string) $draft->getKey());
        $this->assertSame([$draft->getTranslation('title', 'fr'), 'Location meublée · Studio'], [$card['title'], $card['subtitle']]);
        // Le statut, les demandes, la région, le type de bien et le type de location ; plus les autres filtres de la
        // Recherche (décision 2026-12-02-mes-offres-filtres) ; sa mise en avant (contrat 2026-12-18-mise-en-avant-par-packs).
        // La recherche reste.
        $this->assertSame(['status', 'booking_status', 'promotion', 'region', 'property_type', 'rental_type'], array_column($data['filters'], 'name'));
        $this->assertNotNull($data['search']);
        $this->assertSame([(string) $draft->getKey()], array_column($this->asUser($owner)->getJson('/api/v1/lists/offer.mine?filter[status][]=draft')->json('data.items'), 'id'));
    }

    public function test_my_homes_are_filtered_by_the_status_of_their_requests(): void
    {
        // Décision 2026-11-22-logements-filtre-statut-demande.
        $owner = $this->member();
        $homes = [];
        foreach (['pending', 'accepted', 'refused', 'cancelled', 'expired', 'completed'] as $status) {
            $homes[$status] = $this->home(true, $owner);
            Booking::factory()->for($homes[$status])->status(BookingStatusEnum::from($status))->create(['check_in' => today()->addDays(10), 'check_out' => today()->addDays(12)]);
        }
        // Acceptée mais passée : terminée, pas acceptée (décision 2026-11-22-logements-filtre-terminee).
        $over = $this->home(true, $owner);
        Booking::factory()->for($over)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->subDays(5), 'check_out' => today()->subDays(2)]);
        // En attente mais passée : expirée, pas en attente.
        $late = $this->home(true, $owner);
        Booking::factory()->for($late)->create(['check_in' => today()->subDays(3), 'check_out' => today()->subDay()]);
        $ids = fn (string $status): array => collect($this->asUser($owner)->getJson("/api/v1/lists/offer.mine?filter[booking_status][]={$status}")->json('data.items'))->pluck('id')->sort()->values()->all();

        $filter = collect($this->asUser($owner)->getJson('/api/v1/lists/offer.mine')->json('data.filters'))->firstWhere('name', 'booking_status');
        // En puces (décision 2026-11-27-statuts-en-puces).
        $this->assertSame(['Réservation', 'chips'], [$filter['label'], $filter['type']]);
        $this->assertSame(['pending', 'accepted', 'refused', 'cancelled', 'expired', 'completed'], array_column($filter['options'], 'value'));
        $this->assertSame(['En attente', 'Acceptée', 'Refusée', 'Annulée', 'Expirée', 'Terminée'], array_column($filter['options'], 'label'));

        foreach (['pending', 'accepted', 'refused', 'cancelled'] as $status) {
            $this->assertSame([(string) $homes[$status]->getKey()], $ids($status));
        }
        $this->assertSame(collect([$homes['expired'], $late])->map(fn ($home): string => (string) $home->getKey())->sort()->values()->all(), $ids('expired'));
        $this->assertSame(collect([$homes['completed'], $over])->map(fn ($home): string => (string) $home->getKey())->sort()->values()->all(), $ids('completed'));
        $this->assertCount(8, $ids(''));
        // Plusieurs statuts : les logements qui ont une demande dans l'un d'eux (décision 2026-11-27-statuts-en-puces).
        $this->assertSame(
            collect([$homes['pending'], $homes['refused']])->map(fn ($home): string => (string) $home->getKey())->sort()->values()->all(),
            $ids('pending&filter[booking_status][]=refused'),
        );
    }

    public function test_my_bookings_filter_only_offers_i_booked_and_names_the_list_under_filters(): void
    {
        $guest = $this->member();
        $other = $this->member();
        $booked = $this->home(true);
        $notMine = $this->home(true);
        Booking::factory()->for($guest)->for($booked)->create(['check_in' => today()->addDays(3), 'check_out' => today()->addDays(5)]);
        // Une offre réservée par un autre compte : pas dans son filtre (décision 2026-12-18-filtres-sous-titre-liste).
        Booking::factory()->for($other)->for($notMine)->create(['check_in' => today()->addDays(3), 'check_out' => today()->addDays(5)]);

        $list = $this->asUser($guest)->getJson('/api/v1/lists/offer.bookings')->assertOk()->json('data');
        $offer = collect($list['filters'])->firstWhere('name', 'offer');
        $this->assertSame([(string) $booked->getKey()], array_column($offer['options'], 'value'));
        // « Mes réservations » sous « Filtres », une liste privée ; une liste publique, rien.
        $this->assertSame('Mes réservations à venir', $list['filters_subtitle']);
        // Selon la période choisie (décision 2026-12-18-filtres-sous-titre-periode).
        $this->assertSame('Mes réservations passées', $this->asUser($guest)->getJson('/api/v1/lists/offer.bookings?filter[period]=past')->json('data.filters_subtitle'));
        $this->assertArrayNotHasKey('filters_subtitle', $this->withHeaders(['X-Country' => 'CM'])->getJson('/api/v1/lists/offer.browse')->json('data'));
    }
}
