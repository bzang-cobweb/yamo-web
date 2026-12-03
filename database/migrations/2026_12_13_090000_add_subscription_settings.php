<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les abonnements (décision 2026-12-03-abonnements) : le prix d'un abonnement d'offre et de partenaire (vide ou 0 :
 * gratuit, validé tout de suite) et les instructions de paiement, traduites, envoyées avec la référence.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->unsignedInteger('offer_subscription_price')->nullable()->after('partner_display_days');
            $table->unsignedInteger('partner_subscription_price')->nullable()->after('offer_subscription_price');
            $table->json('payment_instructions')->nullable()->after('partner_subscription_price');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn(['offer_subscription_price', 'partner_subscription_price', 'payment_instructions']);
        });
    }
};
