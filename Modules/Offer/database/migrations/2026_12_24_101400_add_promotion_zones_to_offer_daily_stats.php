<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les apparitions et les ouvertures d'une offre dans les deux zones de mise en avant de l'accueil, jour par jour : le bloc
 * « À la une » (`featured_*`) et la tête du carrousel de sa région (`boosted_*`) (« ajouter les statistiques sur ces 2
 * zones à l'accueil », décision 2026-12-20-statistiques-zones-mises-en-avant). Additive : des compteurs à zéro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offer_daily_stats', function (Blueprint $table) {
            $table->unsignedInteger('featured_views')->default(0);
            $table->unsignedInteger('featured_clicks')->default(0);
            $table->unsignedInteger('boosted_views')->default(0);
            $table->unsignedInteger('boosted_clicks')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('offer_daily_stats', function (Blueprint $table) {
            $table->dropColumn(['featured_views', 'featured_clicks', 'boosted_views', 'boosted_clicks']);
        });
    }
};
