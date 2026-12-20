<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les ouvertures d'une offre depuis le carrousel de sa région, jour par jour, en vedette ou non (« compter aussi les clics
 * du carrousel de la région », décision 2026-12-20-clics-carrousel-region). Additive : un compteur à zéro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offer_daily_stats', function (Blueprint $table) {
            $table->unsignedInteger('region_clicks')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('offer_daily_stats', function (Blueprint $table) {
            $table->dropColumn('region_clicks');
        });
    }
};
