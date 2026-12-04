<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les instructions de paiement des abonnements, par pays (décision 2026-12-04-instructions-par-pays) : une liste de
 * `{country_id, text: {fr, en, de}}` ; un pays sans instructions garde celles par défaut (`payment_instructions`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->json('country_payment_instructions')->nullable()->after('payment_instructions');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn('country_payment_instructions');
        });
    }
};
