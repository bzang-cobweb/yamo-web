<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La période où une formule est proposée (décision 2026-12-14-formule-periode) : à partir de `starts_at`, jusqu'à
 * `expires_at` compris ; vides, pas de limite. Les formules existantes n'en ont pas : rien ne change pour elles.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->date('starts_at')->nullable()->after('active');
            $table->date('expires_at')->nullable()->after('starts_at');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropColumn(['starts_at', 'expires_at']);
        });
    }
};
