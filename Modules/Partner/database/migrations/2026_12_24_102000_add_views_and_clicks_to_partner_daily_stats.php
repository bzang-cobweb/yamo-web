<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Toutes les vues et tous les clics d'un partenaire, jour par jour, comme une annonce (`offer_daily_stats`) : de quoi dire
 * les 30 derniers jours (« mais offer_daily_stats les a lui », décision 2026-12-20-statistiques-partenaires-par-jour).
 * Additive ; les totaux de `partners` restent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_daily_stats', function (Blueprint $table) {
            $table->unsignedInteger('views')->default(0)->after('date');
            $table->unsignedInteger('clicks')->default(0)->after('views');
        });
    }

    public function down(): void
    {
        Schema::table('partner_daily_stats', function (Blueprint $table) {
            $table->dropColumn(['views', 'clicks']);
        });
    }
};
