<?php

namespace Modules\Subscription\Database\Seeders;

use Illuminate\Database\Seeder;

class SubscriptionDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Les packs d'offres et les abonnements de partenaires de départ (décisions 2026-12-14-seeder-packs et
        // 2026-12-14-seeder-partenaires).
        $this->call([OfferPackSeeder::class, PartnerPlanSeeder::class]);
    }
}
