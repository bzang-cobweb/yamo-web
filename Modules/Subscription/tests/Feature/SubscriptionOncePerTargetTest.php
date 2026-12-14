<?php

namespace Modules\Subscription\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/**
 * Une formule « une seule fois par offre ou partenaire » (décision 2026-12-13-formule-une-seule-fois) : déjà prise et
 * validée pour une cible, elle ne lui est plus proposée et le serveur la refuse ; décochée, elle reste proposée.
 */
class SubscriptionOncePerTargetTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        $this->cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
    }

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function endingOffer(User $owner): Offer
    {
        return Offer::factory()->for($owner)->create([
            'status' => 'published',
            'country_id' => $this->cameroon->getKey(),
            'starts_at' => today()->subMonth(),
            'expires_at' => today()->addDays(3),
        ]);
    }

    /** @return list<int> */
    private function offeredIds(Offer $offer): array
    {
        return app(SubscriptionService::class)->plansFor($offer)->modelKeys();
    }

    public function test_a_once_only_plan_is_no_longer_offered_nor_accepted_once_taken(): void
    {
        $owner = $this->member();
        $offer = $this->endingOffer($owner);
        $free = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'price' => 0, 'once_per_target' => true]);
        // Une formule d'offre dure un mois ; la payante se distingue par son nombre d'offres (décision
        // 2026-12-14-packs-mensuels).
        $paid = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'max_items' => 2, 'price' => 15000]);
        $this->assertSame([$free->getKey(), $paid->getKey()], $this->offeredIds($offer));

        // Prise une fois (gratuite : validée aussitôt).
        $this->withToken($owner->createToken('t')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])
            ->postJson("/api/v1/offers/{$offer->getKey()}/extend", ['subscription' => $free->getKey()])->assertNoContent();

        // Plus proposée à cette offre ; une seconde demande est refusée. Dans son pack d'une offre, elle ne voit que les
        // formules de sa taille : la payante de 2 offres non plus (décision 2026-12-14-packs-mensuels).
        $this->assertSame([], $this->offeredIds($offer->fresh()));
        $offer->forceFill(['expires_at' => today()->addDays(2)])->save();
        $this->withToken($owner->createToken('t2')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])
            ->postJson("/api/v1/offers/{$offer->getKey()}/extend", ['subscription' => $free->getKey()])->assertUnprocessable()->assertJsonValidationErrors(['subscription']);
        $this->assertSame(1, UserSubscription::query()->count());

        // En packs, une fois par compte : une autre offre du même compte ne la voit plus ; celle d'un autre compte, si
        // (contrat 2026-12-14-abonnements-packs).
        $draft = Offer::factory()->for($owner)->create(['status' => 'draft', 'country_id' => $this->cameroon->getKey()]);
        // La payante, elle, reste proposée.
        $this->assertSame([$paid->getKey()], $this->offeredIds($draft));
        $other = Offer::factory()->for($this->member())->create(['status' => 'draft', 'country_id' => $this->cameroon->getKey()]);
        $this->assertSame([$free->getKey(), $paid->getKey()], $this->offeredIds($other));
    }

    public function test_an_unchecked_plan_stays_offered_after_being_taken(): void
    {
        $owner = $this->member();
        $offer = $this->endingOffer($owner);
        // Un pack gratuit aussi : seule la case « Une seule fois » le limite, alors à une fois par compte (décision
        // 2026-12-14-pack-gratuit-en-mois).
        $free = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 2, 'price' => 0]);
        $this->assertFalse($free->fresh()->once_per_target);

        app(SubscriptionService::class)->request($offer, $free, $owner);

        $this->assertSame([$free->getKey()], $this->offeredIds($offer->fresh()));
        $this->assertSame([$free->getKey()], $this->offeredIds(Offer::factory()->for($owner)->create(['status' => 'draft', 'country_id' => $this->cameroon->getKey()])));
    }
}
