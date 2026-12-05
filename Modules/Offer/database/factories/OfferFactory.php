<?php

namespace Modules\Offer\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Auth\Models\User;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Models\Offer;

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
            if ($this->unidentifiedOwner) {
                return;
            }
            $owner = $offer->user;
            if ($owner !== null && $owner->identified_at === null) {
                $owner->forceFill(['identified_at' => now()])->save();
            }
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
