<?php

namespace Modules\Partner\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * @extends Factory<Partner>
 */
class PartnerFactory extends Factory
{
    protected $model = Partner::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'country_id' => Country::factory(),
            'name' => ['fr' => $name, 'en' => $name],
            'description' => ['fr' => 'Déménagement clés en main.', 'en' => 'Turnkey moving.'],
            'website' => ['fr' => 'https://example.test/fr', 'en' => 'https://example.test/en'],
            'cta_label' => ['fr' => 'Demander un devis', 'en' => 'Get a quote'],
            'status' => PartnerStatusEnum::PUBLISHED,
            // Une période d'affichage en cours, comme après un abonnement validé (décision 2026-12-05-sans-abonnement-gratuit).
            'starts_at' => today()->subMonth(),
            'expires_at' => today()->addMonths(3),
        ];
    }

    /**
     * En vedette jusqu'à `$until` inclus : dans un pack « En vedette » à lui, d'une place, qui finit ce jour-là (contrat
     * 2026-12-20-partenaire-en-vedette).
     */
    public function featuredUntil(\DateTimeInterface $until): static
    {
        return $this->afterCreating(function (Partner $partner) use ($until): void {
            $pack = SubscriptionPack::query()->create([
                'type' => Partner::FEATURED,
                'user_id' => User::factory()->create()->getKey(),
                'country_id' => $partner->country_id,
                'max_items' => 1,
                'starts_at' => now()->subMonth()->startOfDay(),
                'expires_at' => $until,
            ]);
            $partner->joinPack($pack);
        });
    }
}
