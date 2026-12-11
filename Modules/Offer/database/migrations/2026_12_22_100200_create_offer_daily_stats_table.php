<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les vues et les ouvertures de la fiche d'une offre, jour par jour, à partir de maintenant (décision
 * 2026-12-11-statistiques-offre) : de quoi dire les 7 et les 30 derniers jours. Les compteurs totaux de `offers`
 * restent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_daily_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('clicks')->default(0);

            $table->unique(['offer_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_daily_stats');
    }
};
