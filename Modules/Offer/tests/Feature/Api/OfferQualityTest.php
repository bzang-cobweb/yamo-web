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
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferCategory;
use Tests\TestCase;

/**
 * La qualité de l'annonce (décision 2026-12-11-qualite-de-l-annonce) : sur la page de l'offre, le pourcentage et la
 * première chose à faire sous « Informations » ; dans « Informations », ce qui manque sous chaque étape.
 */
class OfferQualityTest extends TestCase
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

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }

    public function test_the_page_says_how_complete_the_listing_is_and_what_is_missing(): void
    {
        $owner = User::factory()->create(['locale' => 'fr', 'email_verified_at' => now()]);
        $owner->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));
        $offer = Offer::factory()->for($owner, 'user')->create(['status' => 'published', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
        $offer->setTranslation('description', 'fr', 'Court.')->save();
        $page = fn (): array => collect($this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->assertOk()->json('data'))->keyBy('key')->all();
        $steps = fn (): array => collect($this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}.info")->assertOk()->json('data'))->keyBy('label')->all();

        // Rien : 0 %, la première chose à faire, les photos.
        $this->assertSame('Annonce complète à 0 % · Ajoutez encore 5 photos', $page()['information']['description']);
        $this->assertSame('Aucune photo · Ajoutez encore 5 photos', $steps()['Photos']['description']);
        $this->assertSame('Indiquez la surface · Indiquez les équipements', $steps()['Caractéristiques']['description']);

        // Photos, surface, équipements : 60 %, puis la description.
        foreach (range(1, 5) as $index) {
            $offer->addMedia(UploadedFile::fake()->image("photo-{$index}.jpg"))->toMediaCollection(Offer::PHOTOS);
        }
        $feature = (string) array_key_first(OfferCategory::childrenOf(app(DomainRegistry::class)->require()->flagGroups()['feature_flags']));
        $offer->forceFill(['details' => [...$offer->details, 'surface' => 30, 'feature_flags' => [$feature]]])->save();
        $this->assertSame('Annonce complète à 60 % · Décrivez davantage le logement (150 caractères au moins)', $page()['information']['description']);

        // Tout : la description habituelle.
        $offer->setTranslation('description', 'fr', str_repeat('Lumineux et calme. ', 10))->save();
        $offer->offerAddress()->create(['address_id' => Address::factory()->create(['street' => 'Rue Joss', 'zip' => '', 'city' => 'Douala'])->getKey()]);
        $this->assertSame(__('offer::offer.space.information_description', [], 'fr'), $page()['information']['description']);
        $this->assertSame('5 photos', $steps()['Photos']['description']);
    }
}
