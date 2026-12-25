<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le statut d'une annonce avant sa désactivation par l'équipe, rendu par « Réactiver » (décision
 * 2026-12-25-reactivee-son-statut-d-avant). Vide pour celles déjà désactivées. Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offers', function (Blueprint $table): void {
            $table->string('status_before_deactivation')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('offers', function (Blueprint $table): void {
            $table->dropColumn('status_before_deactivation');
        });
    }
};
