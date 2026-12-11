<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Tests\TestCase;

/**
 * Dupliquer une offre depuis le menu ⋮ de sa page (décision 2026-12-11-dupliquer-une-offre) : une copie en brouillon,
 * avec ses textes, son prix, ses caractéristiques et ses photos, sans réservations ni compteurs ; pour son propriétaire seul.
 * Et la partager sur WhatsApp (décision 2026-12-11-partager-une-offre).
 */
class OfferMenuActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
    }

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr', 'email_verified_at' => now()]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }

    public function test_the_owner_duplicates_an_offer_as_a_draft(): void
    {
        $owner = $this->member();
        $offer = Offer::factory()->for($owner, 'user')->create([
            'status' => 'published', 'published_at' => now(), 'price' => '45000', 'views_count' => 12, 'clicks_count' => 3,
            'details' => ['property_type' => 'studio', 'rental_type' => 'furnished', 'bedrooms' => 1],
        ]);
        $offer->setTranslation('title', 'fr', 'Studio lumineux')->setTranslation('title', 'en', 'Bright studio')->save();
        $offer->addMedia(UploadedFile::fake()->image('salon.jpg'))->toMediaCollection(Offer::PHOTOS);
        $offer->offerAddress()->create(['address_id' => Address::factory()->create(['street' => 'Rue Joss', 'zip' => '', 'city' => 'Douala'])->getKey(), 'indication' => ['fr' => 'Portail vert']]);
        $offer->informations()->create(['title' => ['fr' => 'Parking'], 'description' => ['fr' => 'Deux places'], 'position' => 0]);
        $offer->blockedDates()->create(['date' => today()->addDays(20)]);
        Booking::factory()->for($offer)->for($this->member())->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays(3), 'check_out' => today()->addDays(5)]);

        // Dans le menu ⋮ de sa page : « Dupliquer », qui revient à « Mes offres » avec un message.
        $menu = collect($this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->assertOk()->json('menu'))->keyBy('key');
        $this->assertSame(['Dupliquer', 'POST', "/v1/offers/{$offer->getKey()}/duplicate", 'back'], [$menu['duplicate']['label'], $menu['duplicate']['method'], $menu['duplicate']['endpoint'], $menu['duplicate']['success']['action']]);

        $this->asUser($owner)->postJson("/api/v1/offers/{$offer->getKey()}/duplicate")->assertNoContent();

        $copy = Offer::query()->whereKeyNot($offer->getKey())->sole();
        $this->assertSame(OfferStatusEnum::DRAFT, $copy->status);
        $this->assertSame(['fr' => 'Studio lumineux (copie)', 'en' => 'Bright studio (copy)'], $copy->getTranslations('title'));
        $this->assertSame([45000.0, 'furnished', 1], [(float) $copy->price, $copy->details['rental_type'], $copy->details['bedrooms']]);
        $this->assertNull($copy->published_at);
        $this->assertSame([0, 0, 0], [(int) $copy->views_count, (int) $copy->clicks_count, $copy->bookings()->count()]);
        $this->assertCount(1, $copy->getMedia(Offer::PHOTOS));
        $this->assertSame(['Rue Joss', 'Portail vert'], [$copy->address?->street, $copy->offerAddress?->getTranslation('indication', 'fr')]);
        $this->assertSame(['Parking' => 'Deux places'], $copy->informations->mapWithKeys(fn ($block): array => [$block->getTranslation('title', 'fr') => $block->getTranslation('description', 'fr')])->all());
        $this->assertSame(0, $copy->blockedDates()->count());
        // L'original ne bouge pas.
        $this->assertCount(1, $offer->refresh()->getMedia(Offer::PHOTOS));
        $this->assertSame('Studio lumineux', $offer->getTranslation('title', 'fr'));

        // La copie est dans « Mes offres ».
        $this->assertContains((string) $copy->getKey(), array_column($this->asUser($owner)->getJson('/api/v1/lists/offer.mine')->json('data.items'), 'id'));
    }

    public function test_an_offer_others_can_open_is_shared_on_whatsapp(): void
    {
        // Décision 2026-12-11-partager-une-offre : son titre et le lien qui ouvre sa fiche dans l'app.
        $owner = $this->member();
        $owner->forceFill(['identified_at' => now()])->save();
        $offer = Offer::factory()->for($owner, 'user')->create(['status' => 'published', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
        $offer->setTranslation('title', 'fr', 'Studio lumineux')->save();
        $menu = fn (): array => collect($this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->assertOk()->json('menu'))->keyBy('key')->all();

        $share = $menu()['share'];
        $this->assertSame('Partager sur WhatsApp', $share['label']);
        $this->assertSame('https://wa.me/?text='.rawurlencode('« Studio lumineux » sur '.config('app.name').' : '.url('/open/offers/'.$offer->getKey())), $share['link']);

        // Un brouillon ne se partage pas : personne d'autre ne l'ouvre.
        $offer->forceFill(['status' => 'draft'])->save();
        $this->assertArrayNotHasKey('share', $menu());
    }

    public function test_the_owner_exports_the_calendar_of_the_offer(): void
    {
        // Décision 2026-12-11-exporter-le-calendrier : réservations acceptées et jours bloqués, sans donnée du client.
        $owner = $this->member();
        $offer = Offer::factory()->for($owner, 'user')->create(['status' => 'published', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
        $guest = User::factory()->create(['first_name' => 'Zéphyrin']);
        $stay = Booking::factory()->for($offer)->for($guest)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays(3), 'check_out' => today()->addDays(5)]);
        Booking::factory()->for($offer)->for($guest)->status(BookingStatusEnum::PENDING)->create(['check_in' => today()->addDays(8), 'check_out' => today()->addDays(9)]);
        Booking::factory()->for($offer)->for($guest)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->subDays(60), 'check_out' => today()->subDays(58)]);
        $offer->blockedDates()->create(['date' => today()->addDays(10)]);

        $link = collect($this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->json('menu'))->firstWhere('key', 'calendar_export');
        $this->assertSame('Exporter le calendrier', $link['label']);

        $ics = $this->get(parse_url($link['link'], PHP_URL_PATH).'?'.parse_url($link['link'], PHP_URL_QUERY))->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->getContent();
        $this->assertSame(2, substr_count($ics, 'BEGIN:VEVENT'));
        $this->assertStringContainsString('DTSTART;VALUE=DATE:'.$stay->check_in->format('Ymd')."\r\nDTEND;VALUE=DATE:".$stay->check_out->format('Ymd')."\r\nSUMMARY:Séjour réservé", $ics);
        $this->assertStringContainsString('DTSTART;VALUE=DATE:'.today()->addDays(10)->format('Ymd')."\r\nDTEND;VALUE=DATE:".today()->addDays(11)->format('Ymd')."\r\nSUMMARY:Indisponible", $ics);
        $this->assertStringNotContainsString('Zéphyrin', $ics);

        // Sans signature : refusé.
        $this->get("/offers/{$offer->getKey()}/calendar.ics")->assertForbidden();
    }

    public function test_a_long_title_is_shortened_before_copy(): void
    {
        $owner = $this->member();
        $offer = Offer::factory()->for($owner, 'user')->create(['status' => 'draft', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
        $offer->setTranslation('title', 'fr', str_repeat('Studio ', 7))->save();

        $this->asUser($owner)->postJson("/api/v1/offers/{$offer->getKey()}/duplicate")->assertNoContent();
        $title = Offer::query()->whereKeyNot($offer->getKey())->sole()->getTranslation('title', 'fr');
        $this->assertLessThanOrEqual(Offer::TITLE_MAX_LENGTH, mb_strlen($title));
        $this->assertStringEndsWith(' (copie)', $title);
    }

    public function test_another_member_cannot_duplicate(): void
    {
        $offer = Offer::factory()->for($this->member(), 'user')->create(['status' => 'published', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);

        $this->asUser($this->member())->postJson("/api/v1/offers/{$offer->getKey()}/duplicate")->assertForbidden();
        $this->assertSame(1, Offer::query()->count());
    }
}
