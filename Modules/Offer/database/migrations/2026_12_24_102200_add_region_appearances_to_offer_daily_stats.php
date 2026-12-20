<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les apparitions d'une offre dans le carrousel de sa région : tirée parmi ses cartes, vue ou non, jour par jour (« apparition ça veut dire que [l'élément] est dans la liste random du carousel », décision
 * 2026-12-20-apparitions-et-vues). Additive : un compteur à zéro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offer_daily_stats', function (Blueprint $table) {
            $table->unsignedInteger('region_appearances')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('offer_daily_stats', function (Blueprint $table) {
            $table->dropColumn('region_appearances');
        });
    }
};
