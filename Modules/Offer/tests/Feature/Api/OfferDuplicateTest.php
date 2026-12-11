<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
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
 */
class OfferDuplicateTest extends TestCase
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
        // L'original ne bouge pas.
        $this->assertCount(1, $offer->refresh()->getMedia(Offer::PHOTOS));
        $this->assertSame('Studio lumineux', $offer->getTranslation('title', 'fr'));

        // La copie est dans « Mes offres ».
        $this->assertContains((string) $copy->getKey(), array_column($this->asUser($owner)->getJson('/api/v1/lists/offer.mine')->json('data.items'), 'id'));
    }

    public function test_another_member_cannot_duplicate(): void
    {
        $offer = Offer::factory()->for($this->member(), 'user')->create(['status' => 'published', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);

        $this->asUser($this->member())->postJson("/api/v1/offers/{$offer->getKey()}/duplicate")->assertForbidden();
        $this->assertSame(1, Offer::query()->count());
    }
}
