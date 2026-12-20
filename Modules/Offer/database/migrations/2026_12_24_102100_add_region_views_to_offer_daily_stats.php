<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les vues d'une offre dans le carrousel de sa région, jour par jour, en vedette ou non (« dans annonces, compter aussi
 * les vues dans le carrousel de la région », décision 2026-12-20-vues-carrousel-region). Additive : un compteur à zéro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offer_daily_stats', function (Blueprint $table) {
            $table->unsignedInteger('region_views')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('offer_daily_stats', function (Blueprint $table) {
            $table->dropColumn('region_views');
        });
    }
};
