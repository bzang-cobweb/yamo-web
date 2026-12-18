<?php

namespace Modules\Offer\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Auth\Models\User;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Models\Offer;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * @extends Factory<Offer>
 */
class OfferFactory extends Factory
{
    protected $model = Offer::class;

    private bool $unidentifiedOwner = false;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            // Le pays actif déjà présent (l'espace pays des tests), sinon un nouveau.
            'country_id' => fn (): int => (int) (Country::query()->where('active', true)->value('id') ?? Country::factory()->create()->getKey()),
            'title' => 'Offre '.fake()->unique()->numberBetween(1, 1000000),
            'description' => null,
            'status' => OfferStatusEnum::DRAFT,
            'price' => null,
            // Un type de location, obligatoire (décision 2026-11-20-contrat-type-de-location).
            'details' => ['rental_type' => 'long_term'],
            // Une période d'affichage en cours, comme après un abonnement validé : plus de période posée à la publication
            // (décision 2026-12-05-sans-abonnement-gratuit). Un test sans période passe des dates vides.
            'starts_at' => today()->subMonth(),
            'expires_at' => today()->addMonths(3),
        ];
    }

    /**
     * L'auteur d'une offre fabriquée est identifié, sauf `withUnidentifiedOwner()` : seules les offres des membres
     * identifiés sont visibles des autres (décision 2026-11-29-offres-des-membres-identifies).
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Offer $offer): void {
            $this->packed($offer);
            if ($this->unidentifiedOwner) {
                return;
            }
            $owner = $offer->user;
            if ($owner !== null && $owner->identified_at === null) {
                $owner->forceFill(['identified_at' => now()])->save();
            }
        });
    }

    /**
     * Une offre fabriquée avec une période d'affichage est dans un pack aux mêmes dates : sans pack, elle n'est jamais
     * affichée (décision 2026-12-15-offre-affichee-seulement-dans-un-pack). Son pack à elle, d'une place, sur une formule
     * inactive (proposée nulle part) ; une offre sans dates, ou déjà dans un pack, n'en reçoit pas.
     */
    private function packed(Offer $offer): void
    {
        if ($offer->starts_at === null || $offer->expires_at === null || $offer->subscription_pack_id !== null) {
            return;
        }
        $plan = Subscription::query()->firstOrCreate(
            ['type' => 'offer', 'country_id' => $offer->country_id, 'active' => false, 'months' => 1, 'price' => 0, 'max_items' => 1],
        );
        $pack = SubscriptionPack::query()->create([
            'type' => 'offer',
            'user_id' => $offer->user_id,
            'country_id' => $offer->country_id,
            'subscription_id' => $plan->getKey(),
            'max_items' => 1,
            'starts_at' => $offer->starts_at,
            'expires_at' => $offer->expires_at,
        ]);
        $offer->forceFill(['subscription_pack_id' => $pack->getKey()])->saveQuietly();
    }

    /**
     * À la une jusqu'à `$until` inclus : dans un pack « À la une » à elle, d'une place, qui finit ce jour-là (contrat
     * 2026-12-18-mise-en-avant-par-packs).
     */
    public function featuredUntil(\DateTimeInterface $until): static
    {
        return $this->afterCreating(fn (Offer $offer) => self::promote($offer, Offer::FEATURED, $until));
    }

    /** En vedette dans sa région jusqu'à `$until` inclus : dans un pack « En vedette dans la région » à elle. */
    public function boostedUntil(\DateTimeInterface $until): static
    {
        return $this->afterCreating(fn (Offer $offer) => self::promote($offer, Offer::BOOSTED, $until));
    }

    /** Un pack de mise en avant du type `$type`, d'une place, du début du mois à `$until`, et l'offre dedans. */
    public static function promote(Offer $offer, string $type, \DateTimeInterface $until): SubscriptionPack
    {
        $pack = SubscriptionPack::query()->create([
            'type' => $type,
            'user_id' => $offer->user_id,
            'country_id' => $offer->country_id,
            'max_items' => 1,
            'starts_at' => now()->subMonth()->startOfDay(),
            'expires_at' => $until,
        ]);
        $offer->joinPack($pack);

        return $pack;
    }

    /**
     * Dans aucun pack, même avec des dates : jamais affichée (la page d'une offre « Dans aucun pack ») ; son pack de
     * fabrique retiré une fois créée.
     */
    public function unpacked(): static
    {
        return $this->afterCreating(function (Offer $offer): void {
            $pack = $offer->subscription_pack_id;
            $offer->forceFill(['subscription_pack_id' => null])->saveQuietly();
            $offer->unsetRelation('subscriptionPack');
            SubscriptionPack::query()->whereKey($pack)->delete();
        });
    }

    /** L'auteur reste non identifié : l'offre n'est visible que de lui. */
    public function withUnidentifiedOwner(): static
    {
        $factory = clone $this;
        $factory->unidentifiedOwner = true;

        return $factory;
    }

    /**
     * À une adresse, avec son indication (décision 2026-11-19-contrat-adresse-offre-table).
     * Une fabrique d'adresses donne une adresse nouvelle à chaque offre.
     *
     * @param  Address|Factory<Address>  $address
     */
    public function at(Address|Factory $address, ?string $indication = null): static
    {
        return $this->afterCreating(fn (Offer $offer) => $offer->offerAddress()->create([
            'address_id' => ($address instanceof Address ? $address : $address->create())->getKey(),
            'indication' => $indication,
        ]));
    }
}
