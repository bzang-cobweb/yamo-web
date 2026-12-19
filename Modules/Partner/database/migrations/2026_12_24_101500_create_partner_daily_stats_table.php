<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les apparitions d'un partenaire dans le carrousel de l'accueil et ses ouvertures depuis là, jour par jour, à partir de
 * maintenant (« faire la même chose pour les partenaires avec le carousel à l'accueil », décision
 * 2026-12-20-statistiques-carrousel-partenaires). Les compteurs totaux de `partners` restent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_daily_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('home_views')->default(0);
            $table->unsignedInteger('home_clicks')->default(0);

            $table->unique(['partner_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_daily_stats');
    }
};
