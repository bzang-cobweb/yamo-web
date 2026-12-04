<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les prix d'abonnement sont ceux des formules, par type, pays et durée (décision 2026-12-04-formules-abonnement) :
 * plus de prix unique dans les réglages. Les instructions de paiement restent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn(['offer_subscription_price', 'partner_subscription_price']);
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->unsignedInteger('offer_subscription_price')->nullable()->after('partner_display_days');
            $table->unsignedInteger('partner_subscription_price')->nullable()->after('offer_subscription_price');
        });
    }
};
