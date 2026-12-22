<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\BookingRequestRefused;
use Tests\TestCase;

/**
 * Le calendrier d'un logement, pour son propriétaire (décision
 * 2026-11-19-contrat-calendrier-offre) : le mois, le panneau d'un jour, bloquer et
 * débloquer, le bouton de la carte de « Mes logements ».
 */
class OfferCalendarApiTest extends TestCase
{
    use RefreshDatabase;

    private int $phones = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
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
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }

    private function home(bool $furnished = true): Offer
    {
        $owner = $this->member(['phone' => '+23769000010'.(++$this->phones), 'phone_verified_at' => now()]);

        return Offer::factory()->for($owner, 'user')->create([
            'status' => 'published', 'price' => '45000',
            'details' => ['property_type' => 'studio', 'rental_type' => ($furnished ? 'furnished' : 'long_term')],
        ]);
    }

    /** Un séjour du jour `$in` au jour `$out` (comptés depuis aujourd'hui). */
    private function stay(Offer $offer, int $in, int $out, BookingStatusEnum $status = BookingStatusEnum::PENDING, array $guest = []): Booking
    {
        return Booking::factory()->for($offer)->for($this->member($guest))->status($status)->create([
            'check_in' => today()->addDays($in), 'check_out' => today()->addDays($out),
        ]);
    }

    private function request(Offer $offer, int $in, ?int $out = null): TestResponse
    {
        $data = ['check_in' => today()->addDays($in)->toDateString(), 'message' => null];
        if ($out !== null) {
            $data += ['check_out' => today()->addDays($out)->toDateString(), 'guests' => '1'];
        }

        return $this->asUser($this->member())->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $data);
    }

    private function block(Offer $offer, int $day): void
    {
        $offer->blockedDates()->create(['date' => today()->addDays($day)]);
    }

    /** Le mois de `today() + $days`, au format `AAAA-MM`. */
    private function monthOf(int $days): string
    {
        return today()->addDays($days)->format('Y-m');
    }

    /** @return array<string, array{date: string, day: int, state: string, dot: string|null}> */
    private function days(Offer $offer, string $month): array
    {
        return collect($this->asUser($offer->user)->getJson("/api/v1/offers/{$offer->getKey()}/calendar?month={$month}")->assertOk()->json('data.days'))->keyBy('date')->all();
    }

    private function date(int $days): string
    {
        return today()->addDays($days)->toDateString();
    }

    public function test_only_the_owner_sees_the_calendar_and_the_home_card_opens_it(): void
    {
        $offer = $this->home();

        $this->withHeaders(['X-Country' => 'CM'])->getJson("/api/v1/offers/{$offer->getKey()}/calendar")->assertUnauthorized();
        $this->asUser($this->member())->getJson("/api/v1/offers/{$offer->getKey()}/calendar")->assertNotFound();
        $this->asUser($this->member())->putJson("/api/v1/offers/{$offer->getKey()}/blocked-dates/{$this->date(3)}")->assertNotFound();

        $data = $this->asUser($offer->user)->getJson("/api/v1/offers/{$offer->getKey()}/calendar")->assertOk()->json('data');
        $this->assertSame(today()->format('Y-m'), $data['month']);
        // « Calendrier » dans la barre du haut, à gauche, le titre de l'offre dessous ; rien dans le contenu (« page detail
        // calendrier d'une offre mettre calendrier comme titre et titre de l'offre comme sous-titre »).
        $this->assertSame(['Calendrier', $offer->getTranslation('title', 'fr'), 'left', null], [$data['title'], $data['subtitle'], $data['title_align'], $data['heading']]);
        // Ni titre composé, ni adresse, ni indications (décision 2026-12-02-calendrier-offre-titre).
        $this->assertSame([null, null, null], [$data['composed_title'], $data['address'], $data['indication']]);
        $this->assertSame(today()->daysInMonth, count($data['days']));
        $this->assertSame(today()->startOfMonth()->dayOfWeekIso - 1, $data['offset']);
        $this->assertCount(7, $data['weekdays']);
        $this->assertSame(['accepted', 'pending', 'conflict', 'blocked'], array_column($data['legend'], 'tone'));
        $this->assertSame(today()->subMonth()->format('Y-m'), $data['previous']);
        $this->assertSame(today()->addMonthNoOverflow()->format('Y-m'), $data['next']);

        // « Calendrier » est un lien de la page de l'offre (décision 2026-12-05-page-offre).
        $calendar = collect($this->asUser($offer->user)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->assertOk()->json('data'))->firstWhere('key', 'calendar');
        $this->assertSame(['Calendrier', "/offers/{$offer->getKey()}/calendar"], [$calendar['label'], $calendar['link']]);
    }

    public function test_the_card_opens_the_calendar_on_the_next_day_to_handle(): void
    {
        // Décision 2026-12-03-calendrier-prochain-jour-a-traiter.
        $link = function (Offer $offer): string {
            // Le lien « Calendrier » de la page de l'offre (décision 2026-12-05-page-offre).
            return collect($this->asUser($offer->user)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->json('data'))->firstWhere('key', 'calendar')['link'];
        };
        $offer = $this->home();
        $calendar = "/offers/{$offer->getKey()}/calendar";

        // Une acceptée, une annulée : rien à traiter, aujourd'hui.
        $this->stay($offer, 2, 4, BookingStatusEnum::ACCEPTED);
        $this->stay($offer, 5, 6, BookingStatusEnum::CANCELLED);
        $this->assertSame($calendar, $link($offer));

        // Une demande en attente : son premier jour.
        $this->stay($offer, 10, 12);
        $this->assertSame($calendar.'?day='.today()->addDays(10)->toDateString(), $link($offer));

        // Un conflit plus loin ne passe pas avant : on ouvre sur la première demande à accepter ou refuser.
        $this->stay($offer, 15, 17, BookingStatusEnum::ACCEPTED);
        $this->stay($offer, 16, 18);
        $this->assertSame($calendar.'?day='.today()->addDays(10)->toDateString(), $link($offer));
        // Une demande en attente plus proche, en conflit ou non : elle d'abord.
        $this->stay($offer, 3, 5, BookingStatusEnum::PENDING);
        $this->assertSame($calendar.'?day='.today()->addDays(3)->toDateString(), $link($offer));
    }

    public function test_the_my_offers_tab_shows_every_offer_in_one_month(): void
    {
        // Décision 2026-12-02-calendrier-mes-offres. Tout dans un même mois, celui d’après le prochain.
        $b = (int) today()->diffInDays(today()->addMonthsNoOverflow(2)->startOfMonth());
        $studio = $this->home();
        $house = Offer::factory()->for($studio->user, 'user')->create([
            'status' => 'published', 'price' => '150000', 'title' => ['fr' => 'Maison Bonapriso'],
            'details' => ['property_type' => 'house', 'rental_type' => 'long_term'],
        ]);
        $other = $this->home();
        $this->stay($studio, $b + 5, $b + 7, BookingStatusEnum::ACCEPTED);
        $this->stay($house, $b + 6, $b + 7);
        $this->stay($other, $b + 10, $b + 11);
        $this->block($studio, $b + 15);
        $this->block($studio, $b + 16);
        $this->block($house, $b + 16);
        // Deux séjours en attente la même nuit sur la maison : un chevauchement.
        $this->stay($house, $b + 20, $b + 21);
        $this->stay($house, $b + 20, $b + 21);
        $owner = $studio->user;

        $this->withHeaders(['X-Country' => 'CM'])->getJson('/api/v1/my-offers/calendar')->assertUnauthorized();
        $data = $this->asUser($owner)->getJson('/api/v1/my-offers/calendar?month='.$this->monthOf($b + 5))->assertOk()->json('data');
        // Sans titre (décision 2026-12-02-calendrier-sans-titre).
        $this->assertSame(['Calendrier', null, null, null], [$data['title'], $data['heading'], $data['composed_title'], $data['address']]);
        // Des points, pas de couleurs (décision 2026-12-02-calendrier-toutes-offres-points) : la légende, deux points.
        // Quatre points, dans leur ordre sous un jour (décision 2026-12-02-calendrier-quatre-points).
        $this->assertSame([['dot', 'danger', 'En conflit'], ['dot', 'warning', 'En attente'], ['dot', 'success', 'Acceptée'], ['dot', 'blocked', 'Indisponible']], array_map(fn (array $entry): array => [$entry['kind'], $entry['tone'], $entry['label']], $data['legend']));

        $cell = function (int $day) use ($owner): array {
            $days = collect($this->asUser($owner)->getJson('/api/v1/my-offers/calendar?month='.$this->monthOf($day))->json('data.days'))->keyBy('date');
            $found = $days[$this->date($day)];

            return [$found['state'], $found['dot'], $found['dots']];
        };
        // Un point par état présent ce jour-là, sur l'une de ses offres ; `dot`, le premier. Accepté sur une offre, en
        // attente sur l'autre : les deux.
        $this->assertSame(['free', 'warning', ['warning', 'success']], $cell($b + 6));
        $this->assertSame(['free', 'success', ['success']], $cell($b + 5));
        // La demande d'un autre propriétaire n'y est pas.
        $this->assertSame(['free', null, []], $cell($b + 10));
        $this->assertSame(['free', 'blocked', ['blocked']], $cell($b + 16));
        // Un chevauchement : rouge, et ses demandes en attente.
        $this->assertSame(['free', 'danger', ['danger', 'warning']], $cell($b + 20));
        $this->assertSame(['free', null, []], $cell($b + 25));

        // Le jour : les demandes de toutes ses offres, avec le titre de l'offre ; ni bloquer ni débloquer.
        $panel = $this->asUser($owner)->getJson('/api/v1/my-offers/calendar/'.$this->date($b + 6))->assertOk()->json('data');
        $this->assertCount(2, $panel['items']);
        // L'offre dans la ligne sous le membre, après où en est la demande (décision 2026-12-10-demandes-comme-messages).
        $offerOf = fn (array $item): string => (string) str($item['subtitle'])->before("\n");
        $this->assertEqualsCanonicalizing([$studio->getTranslation('title', 'fr'), 'Maison Bonapriso'], array_map($offerOf, $panel['items']));
        $this->assertNull($panel['action']);
        // Les boutons de la demande sur sa carte (décision 2026-12-07-calendrier-boutons-sur-les-cartes).
        $this->assertNotSame([], collect($panel['items'])->first(fn (array $item): bool => $offerOf($item) === 'Maison Bonapriso')['actions']);
        // Une ligne par offre (décision 2026-12-02-calendrier-offres-du-jour) : d'abord celle qui attend une réponse ; ses
        // pastilles ; elle ouvre son calendrier sur ce jour.
        $this->assertSame([(string) $house->getKey(), (string) $studio->getKey()], array_column($panel['offers'], 'id'));
        $this->assertSame([
            'id' => (string) $house->getKey(), 'title' => 'Maison Bonapriso', 'subtitle' => null, 'image' => null,
            'link' => '/offers/'.$house->getKey().'/calendar?day='.$this->date($b + 6),
            'opens_in' => 'page',
            'tags' => [['label' => '1 en attente', 'tone' => 'warning']],
        ], $panel['offers'][0]);
        $this->assertSame([['label' => '1 acceptée', 'tone' => 'success']], $panel['offers'][1]['tags']);
        // L'adresse seule, sans le titre composé ; sans adresse, rien (ci-dessus).
        $house->offerAddress()->create(['address_id' => Address::factory()->create(['street' => 'Rue Joss', 'zip' => '', 'city' => 'Douala'])->getKey()]);
        $this->assertSame('Rue Joss, Douala', $this->asUser($owner)->getJson('/api/v1/my-offers/calendar/'.$this->date($b + 6))->json('data.offers.0.subtitle'));
        $this->assertArrayNotHasKey('groups', $panel);
        // Un jour bloqué pour une offre seulement : sa ligne, « Bloqué ».
        $blocked = $this->asUser($owner)->getJson('/api/v1/my-offers/calendar/'.$this->date($b + 15))->json('data.offers');
        $this->assertSame([[(string) $studio->getKey(), [['label' => 'Indisponible', 'tone' => 'blocked']]]], array_map(fn (array $row): array => [$row['id'], $row['tags']], $blocked));
        // Un chevauchement : plus de pastille « En conflit », seulement ses demandes en attente (décision
        // 2026-12-12-calendrier-sans-pastille-conflit).
        $conflict = $this->asUser($owner)->getJson('/api/v1/my-offers/calendar/'.$this->date($b + 20))->json('data.offers');
        $this->assertNotContains('En conflit', collect($conflict)->flatMap(fn (array $row): array => array_column($row['tags'], 'label'))->all());
        $this->assertNotSame([], $conflict);
    }

    public function test_each_day_shows_accepted_pending_overlap_blocked_past_and_free(): void
    {
        $offer = $this->home();
        $this->stay($offer, 40, 43, BookingStatusEnum::ACCEPTED);
        $this->stay($offer, 42, 45);
        $this->stay($offer, 50, 51, BookingStatusEnum::REFUSED);
        $offer->blockedDates()->create(['date' => today()->addDays(47)]);
        $this->stay($offer, 47, 48);

        $month = $this->monthOf(40);
        $days = $this->days($offer, $month) + $this->days($offer, $this->monthOf(51));

        $this->assertSame('accepted', $days[$this->date(40)]['state']);
        $this->assertSame('conflict', $days[$this->date(42)]['state']);
        // Le jour du départ n'est pas une nuit occupée.
        $this->assertSame('pending', $days[$this->date(43)]['state']);
        $this->assertSame('free', $days[$this->date(45)]['state']);
        $this->assertSame('conflict', $days[$this->date(47)]['state']);
        $this->assertSame('free', $days[$this->date(50)]['state']);
        $this->assertSame('past', $this->days($offer, today()->subMonth()->format('Y-m'))[today()->subMonth()->startOfMonth()->toDateString()]['state']);
    }

    public function test_two_pending_stays_on_the_same_night_are_an_overlap(): void
    {
        // Décision 2026-11-22-calendrier-chevauchement-en-attente.
        $this->travelTo('2026-11-05 10:00:00');
        $offer = $this->home();
        $this->stay($offer, 40, 43);
        $this->stay($offer, 42, 45);

        $days = $this->days($offer, $this->monthOf(40));
        $this->assertSame('pending', $days[$this->date(41)]['state']);
        $this->assertSame('conflict', $days[$this->date(42)]['state']);
        $this->assertSame('pending', $days[$this->date(43)]['state']);
    }

    public function test_two_pending_visits_on_the_same_day_are_no_overlap(): void
    {
        // Décision 2026-12-06-contrat-vente (remplace 2026-11-22-calendrier-visites-chevauchement) : plusieurs visites le
        // même jour s'acceptent toutes, le jour reste « en attente ».
        $this->travelTo('2026-11-05 10:00:00');
        $offer = $this->home(false);
        Booking::factory()->for($offer)->for($this->member())->visit()->create(['check_in' => today()->addDays(40)]);
        Booking::factory()->for($offer)->for($this->member())->visit()->create(['check_in' => today()->addDays(40)]);
        Booking::factory()->for($offer)->for($this->member())->visit()->create(['check_in' => today()->addDays(41)]);

        $days = $this->days($offer, $this->monthOf(40));
        $this->assertSame('pending', $days[$this->date(40)]['state']);
        $this->assertSame('pending', $days[$this->date(41)]['state']);
    }

    public function test_visits_color_their_day_like_stays(): void
    {
        // Une date fixe : les jours +40 à +42 restent dans le même mois (le 21 novembre, +41 passait en janvier).
        $this->travelTo('2026-11-05 10:00:00');
        $offer = $this->home(false);
        Booking::factory()->for($offer)->for($this->member())->visit()->create(['check_in' => today()->addDays(40)]);
        Booking::factory()->for($offer)->for($this->member())->visit()->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays(41)]);
        Booking::factory()->for($offer)->for($this->member())->visit()->create(['check_in' => today()->addDays(42)]);
        $offer->blockedDates()->create(['date' => today()->addDays(42)]);

        $data = $this->asUser($offer->user)->getJson("/api/v1/offers/{$offer->getKey()}/calendar?month={$this->monthOf(40)}")->json('data');
        $days = collect($data['days'])->keyBy('date');
        $this->assertSame(['state' => 'pending', 'dot' => null], array_intersect_key($days[$this->date(40)], ['state' => 1, 'dot' => 1]));
        $this->assertSame('accepted', $days[$this->date(41)]['state']);
        // Une visite en attente sur un jour bloqué : en rouge.
        if (isset($days[$this->date(42)])) {
            $this->assertSame('conflict', $days[$this->date(42)]['state']);
        }
        $this->assertSame(['day', 'day', 'day', 'day'], array_column($data['legend'], 'kind'));
        // Les mots des statuts, séjours comme visites (décision 2026-12-02-legende-statuts).
        $this->assertSame(['Acceptée', 'En attente', 'En conflit', 'Indisponible'], array_column($data['legend'], 'label'));
    }

    public function test_a_request_of_the_day_opens_its_short_page(): void
    {
        // Décision 2026-12-07-calendrier-page-courte : une page, pas un formulaire ; le membre, les dates, le statut, les
        // boutons.
        $offer = $this->home();
        $pending = $this->stay($offer, 40, 43);

        $day = $this->asUser($offer->user)->getJson("/api/v1/offers/{$offer->getKey()}/calendar/{$this->date(41)}")->assertOk()->json('data');
        // La carte n'ouvre rien ; ses boutons suffisent (décision 2026-12-08-calendrier-cartes-sans-lien).
        $this->assertNull($day['items'][0]['link']);

        $page = $this->asUser($offer->user)->getJson('/api/v1/auth/me/menu/booking.'.$pending->getKey().'.calendar')->assertOk()->json();
        $this->assertSame([(string) $pending->user->display_name, 'En attente', []], [$page['header']['title'], $page['header']['tags'][0]['label'], $page['data']]);
        $this->assertStringStartsWith('Séjour du ', $page['header']['subtitle']);
        $this->assertSame(['Accepter', 'Refuser'], [$page['footer']['label'], $page['footer']['secondary']['label']]);
        $this->assertSame('/pages/booking.'.$pending->getKey(), $page['menu'][0]['link']);

        // Séjour terminé : le bloc « Votre avis » et le bas ouvrent « Laisser votre avis ».
        $done = $this->stay($offer, -6, -3, BookingStatusEnum::COMPLETED);
        $page = $this->asUser($offer->user)->getJson('/api/v1/auth/me/menu/booking.'.$done->getKey().'.calendar')->json();
        $this->assertSame(['Votre avis', 'Laisser votre avis', 'offer.booking.review-guest', 'sheet'], [$page['data'][0]['label'], $page['data'][0]['description'], $page['data'][0]['form'], $page['data'][0]['opens_in']]);
        // Le membre n'a pas donné son avis : « Inviter à donner un avis », et « Laisser votre avis » à côté (décision
        // 2026-12-12-noter-le-client-en-premier).
        $this->assertSame('Inviter à donner un avis', $page['footer']['label']);
        $this->assertSame('Laisser votre avis', $page['footer']['secondary']['label']);
        // Une autre page que `calendar` : 404.
        $this->asUser($offer->user)->getJson('/api/v1/auth/me/menu/booking.'.$pending->getKey().'.autre')->assertNotFound();
    }

    public function test_the_accept_form_lists_the_conflicting_requests_as_read_only_boxes(): void
    {
        // Décision 2026-12-08-conflits-en-cases.
        $offer = $this->home();
        $chosen = $this->stay($offer, 40, 43);
        $other = $this->stay($offer, 41, 44);
        $alone = $this->stay($offer, 50, 52);

        // « Accepter » ouvre le formulaire directement, conflit ou pas.
        $footer = $this->asUser($offer->user)->getJson('/api/v1/auth/me/menu/booking.'.$chosen->getKey())->assertOk()->json('footer');
        $this->assertSame(['offer.booking.accept', 'sheet'], [$footer['form'], $footer['opens_in']]);
        // Des cases cochées, grisées : une par demande (le membre, son type et ses dates) ; plus de note (décision
        // 2026-12-08-conflits-en-cases).
        $form = $this->asUser($offer->user)->getJson('/api/v1/forms/offer.booking.accept?record='.$chosen->getKey())->assertOk()->json('data');
        $this->assertSame(__('offer::booking.payment.host', ['app' => config('app.name')]), $form['notice']);
        $box = collect($form['fields'])->firstWhere('name', 'conflicts');
        $this->assertSame(['checkbox_group', '1 réservation de séjour en conflit sur ces dates', 'Les réservations sélectionnées seront refusées.', false, [(string) $other->getKey()]], [$box['type'], $box['label'], $box['help'], (bool) ($box['readonly'] ?? false), $box['default']]);
        // L'aide en rouge (décision 2026-12-08-aide-en-rouge).
        $this->assertSame('danger', $box['help_tone']);
        // En libellé, plus en note (décision 2026-12-08-conflits-libelle).
        $this->assertNull($box['notice'] ?? null);
        $this->assertSame([['value' => (string) $other->getKey(), 'label' => $other->user->display_name."\nSéjour ".$other->period('fr')]], array_map(fn (array $option): array => array_intersect_key($option, ['value' => 1, 'label' => 1]), $box['options']));
        // Cochée : refusée avec « Ces dates sont déjà prises. » ; décochée : reste en attente (décision 2026-12-08-conflits-a-cocher).
        $third = $this->stay($offer, 42, 45);
        $this->asUser($offer->user)->postJson("/api/v1/bookings/{$chosen->getKey()}/answer", ['answer' => 'accept', 'conflicts' => [(string) $other->getKey()]])->assertNoContent();
        $this->assertSame(['refused', 'Ces dates sont déjà prises.'], [$other->refresh()->status->value, $other->refusal_message]);
        $this->assertSame('pending', $third->refresh()->status->value);
        // Sans conflit : pas de cases.
        $this->assertNull(collect($this->asUser($offer->user)->getJson('/api/v1/forms/offer.booking.accept?record='.$alone->getKey())->json('data.fields'))->firstWhere('name', 'conflicts'));
        // Plus de panneau des conflits.
        $this->asUser($offer->user)->getJson('/api/v1/auth/me/menu/booking.'.$chosen->getKey().'.conflicts')->assertNotFound();
    }

    public function test_the_day_panel_lists_its_requests_with_their_buttons_and_blocks_or_unblocks(): void
    {
        $offer = $this->home();
        $pending = $this->stay($offer, 40, 43);
        $this->stay($offer, 50, 52, BookingStatusEnum::ACCEPTED);

        $day = $this->asUser($offer->user)->getJson("/api/v1/offers/{$offer->getKey()}/calendar/{$this->date(41)}")->assertOk()->json('data');
        $this->assertSame([(string) $pending->getKey()], array_column($day['items'], 'id'));
        // Sans afficher ou masquer l'adresse (décision 2026-11-22-calendrier-sans-adresse).
        // Sur la carte, ses boutons : « Accepter » et « Refuser », chacun son formulaire (décision
        // 2026-12-07-calendrier-boutons-sur-les-cartes) ; plus de lignes d'agenda.
        $this->assertSame([['Accepter', 'primary', 'offer.booking.accept'], ['Refuser', 'destructive', 'offer.booking.refuse']], array_map(fn (array $action): array => [$action['label'], $action['style'], $action['form']['form']], $day['items'][0]['actions']));
        $this->assertArrayNotHasKey('entries', $day);
        // Avec ses boutons, pas de pastilles (décision 2026-12-12-calendrier-pastilles-sans-boutons) ; une acceptée, sans
        // bouton chez l'hôte : ses pastilles, le statut et l'échéance.
        $this->assertSame([], $day['items'][0]['counters']);
        $later = $this->asUser($offer->user)->getJson("/api/v1/offers/{$offer->getKey()}/calendar/{$this->date(51)}")->assertOk()->json('data.items.0');
        $this->assertSame([[], ['Acceptée', 'Arrivée dans 50 jours']], [$later['actions'], array_column($later['counters'], 'label')]);
        // Ouverts dans un panneau (décision 2026-12-07-calendrier-boutons-en-panneau).
        $this->assertSame(['sheet', 'sheet'], array_column($day['items'][0]['actions'], 'opens_in'));
        // « Accepter » et « Refuser » : le membre dans la barre, la demande en titre, les dates dessous (décision
        // 2026-12-07-panneau-membre-titre-type).
        // « Accepter » : l'action dans la barre, le client en tête (décision 2026-12-10-accepter-visite-titre).
        $form = $this->asUser($offer->user)->getJson("/api/v1/forms/offer.booking.accept?record={$pending->getKey()}")->assertOk()->json('data');
        // Puis « Séjour » (décision 2026-12-17-accepter-refuser-titre-type-offre).
        $this->assertSame(['Séjour', (string) $pending->user->display_name], [$form['navigation_title'], $form['avatar']['name']]);
        // « Refuser » : l'action dans la barre, le client en tête (décision 2026-12-10-refuser-visite-titre).
        $form = $this->asUser($offer->user)->getJson("/api/v1/forms/offer.booking.refuse?record={$pending->getKey()}")->assertOk()->json('data');
        $this->assertSame(['Séjour', (string) $pending->user->display_name], [$form['navigation_title'], $form['avatar']['name']]);
        // Sous le membre, la date de la réservation, comme partout (décision 2026-12-11-calendrier-date-de-la-reservation).
        $this->assertSame($pending->created_at->toIso8601String(), $day['items'][0]['date']);
        // Le statut dans la ligne sous le membre, plus en pastille (décision 2026-12-10-demandes-comme-messages).
        $this->assertNull($day['items'][0]['tag'] ?? null);
        // La carte de « Demandes reçues », la même que dans la liste (décision 2026-11-22-calendrier-carte-demandes-recues) :
        // le statut, le nom du membre, le type et les dates.
        $card = $day['items'][0];
        $received = collect($this->asUser($offer->user)->getJson("/api/v1/lists/offer.bookings.received?filter[offer]={$offer->getKey()}")->json('data.items'))->firstWhere('id', (string) $pending->getKey());
        // Le même statut, placé à droite dans le calendrier (décision 2026-12-07-calendrier-statut-a-droite).
        // Sans le titre de l'offre : le calendrier est le sien (« dans page detail calendrier cards enlever le titre de
        // l'offre ») ; la liste le garde.
        $this->assertSame([$offer->getTranslation('title', 'fr'), null], [$received['subtitle'], $card['subtitle']]);
        // Le type et les dates en gras, des deux côtés (décision 2026-12-19-cartes-recues-alignees).
        $this->assertSame([$received['title'], $received['highlight'], $received['detail'] ?? null, $received['image_layout']], [$card['title'], $card['highlight'], $card['detail'] ?? null, $card['image_layout']]);
        // Le nom du membre sans lien (décision 2026-11-22-calendrier-membre-sans-lien).
        $this->assertArrayNotHasKey('title_link', $card);
        // Sans la pastille des non lues, même avec une notification non lue (décision 2026-11-22-calendrier-sans-non-lues).
        // Une non lue dans sa conversation (chantier 2026-12-08-conversations).
        app(MessageService::class)->record(app(ConversationService::class)->for($pending, Conversation::TOPIC_BOOKING), null, 'updated', null, null, [$offer->user]);
        $this->assertSame(1, collect($this->asUser($offer->user)->getJson("/api/v1/lists/offer.bookings.received?filter[offer]={$offer->getKey()}")->json('data.items'))->firstWhere('id', (string) $pending->getKey())['unread_count'] ?? 0);
        $this->assertArrayNotHasKey('unread_count', $this->asUser($offer->user)->getJson("/api/v1/offers/{$offer->getKey()}/calendar/{$this->date(41)}")->json('data.items.0'));
        // Sans le message (décision 2026-11-22-calendrier-sans-message).
        $pending->update(['message' => 'J’arrive tard.']);
        $this->assertNull($this->asUser($offer->user)->getJson("/api/v1/offers/{$offer->getKey()}/calendar/{$this->date(41)}")->json('data.items.0.quote'));
        $this->assertNull($card['tag'] ?? null);
        // Le jour en toutes lettres (décision 2026-12-02-calendrier-sans-erreur).
        $long = today()->addDays(41)->locale('fr')->isoFormat('dddd D MMMM');
        // « Indisponible » plutôt que « bloquer » (décision 2026-12-02-jour-indisponible).
        // Le bouton ouvre un formulaire en panneau à la hauteur de son contenu (« faire un formulaire qui s'ouvre dans un
        // panel avec hauteur adaptée ») ; il dit que la demande en attente sera refusée, sans nommer son auteur (décisions
        // 2026-12-02-indisponible-refuse-les-demandes et 2026-12-02-indisponible-sans-noms).
        $record = $offer->getKey().'.'.$this->date(41);
        $this->assertSame(['Rendre indisponible le '.$long, ['form' => 'offer.calendar.block', 'record' => $record], 'sheet', null, null], [$day['action']['label'], $day['action']['form'], $day['action']['opens_in'], $day['action']['confirm'], $day['action']['submission']]);
        $form = $this->asUser($offer->user)->getJson('/api/v1/forms/offer.calendar.block?record='.$record)->assertOk()->json('data');
        // Une barre sans titre (« enlever le titre du panel »), la date en titre du formulaire.
        $this->assertSame(['', 'Rendre indisponible le '.$long, 'La réservation en attente ce jour-là sera refusée, et son auteur prévenu.', true], [$form['navigation_title'], $form['title'], $form['description'], $form['fit_content']]);
        $this->assertStringNotContainsString((string) $pending->user->full_name, $form['description']);
        $this->assertSame(['Rendre indisponible', 'PUT', "/v1/offers/{$offer->getKey()}/blocked-dates/{$this->date(41)}", true, 'back'], [$form['submit']['label'], $form['submit']['method'], $form['submit']['endpoint'], $form['submit']['destructive'], $form['submit']['success']['action']]);
        $this->asUser($this->member())->getJson('/api/v1/forms/offer.calendar.block?record='.$record)->assertNotFound();
        $this->asUser($offer->user)->getJson('/api/v1/forms/offer.calendar.block?record=abc')->assertNotFound();

        // Un jour libre ; un jour pris par un séjour accepté ne se bloque pas.
        $free = $this->asUser($offer->user)->getJson("/api/v1/offers/{$offer->getKey()}/calendar/{$this->date(30)}")->json('data');
        $this->assertSame([], $free['items']);
        $this->assertSame('Aucune réservation ce jour-là.', $free['empty']);
        $taken = $this->asUser($offer->user)->getJson("/api/v1/offers/{$offer->getKey()}/calendar/{$this->date(50)}")->json('data');
        $this->assertNull($taken['action']);
        $this->assertSame('Un séjour accepté occupe ce jour : il ne peut pas être rendu indisponible.', $taken['note']);
        $this->asUser($offer->user)->putJson("/api/v1/offers/{$offer->getKey()}/blocked-dates/{$this->date(50)}")->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->asUser($offer->user)->putJson("/api/v1/offers/{$offer->getKey()}/blocked-dates/{$this->date(-1)}")->assertUnprocessable();

        // Bloquer, deux fois sans doublon ; puis débloquer.
        $this->asUser($offer->user)->putJson("/api/v1/offers/{$offer->getKey()}/blocked-dates/{$this->date(30)}")->assertNoContent();
        $this->asUser($offer->user)->putJson("/api/v1/offers/{$offer->getKey()}/blocked-dates/{$this->date(30)}")->assertNoContent();
        $this->assertSame(1, $offer->blockedDates()->count());
        $this->assertSame('blocked', $this->days($offer, $this->monthOf(30))[$this->date(30)]['state']);
        $this->assertSame('Rendre disponible le '.today()->addDays(30)->locale('fr')->isoFormat('dddd D MMMM'), $this->asUser($offer->user)->getJson("/api/v1/offers/{$offer->getKey()}/calendar/{$this->date(30)}")->json('data.action.label'));
        $this->asUser($offer->user)->deleteJson("/api/v1/offers/{$offer->getKey()}/blocked-dates/{$this->date(30)}")->assertNoContent();
        $this->assertSame(0, $offer->blockedDates()->count());
        // Sans demande en attente : le texte simple.
        $this->assertSame('Plus personne ne pourra réserver cette annonce à cette date.', $this->asUser($offer->user)->getJson('/api/v1/forms/offer.calendar.block?record='.$free['action']['form']['record'])->json('data.description'));

        // Rendre indisponible un jour qui a une demande en attente : elle est refusée, avec « Ces dates ne sont plus
        // disponibles. », et son membre prévenu ; une demande en attente un autre jour ne bouge pas.
        $other = $this->stay($offer, 60, 61);
        $this->asUser($offer->user)->putJson("/api/v1/offers/{$offer->getKey()}/blocked-dates/{$this->date(41)}")->assertNoContent();
        $this->assertSame([BookingStatusEnum::REFUSED, 'Ces dates sont déjà prises.'], [$pending->fresh()->status, $pending->fresh()->refusal_message]);
        Notification::assertSentTo($pending->user, BookingRequestRefused::class);
        $this->assertSame(BookingStatusEnum::PENDING, $other->fresh()->status);
    }
}
