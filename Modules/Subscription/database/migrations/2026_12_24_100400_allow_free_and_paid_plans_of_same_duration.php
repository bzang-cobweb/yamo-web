<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un essai gratuit et une formule payante de même durée (décision 2026-12-14-seeder-partenaires) : l'unicité porte aussi
 * sur le prix ; le back-office garde une seule formule gratuite et une seule payante par type, pays, durée et nombre
 * d'offres.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->unique(['type', 'country_id', 'months', 'max_items', 'price']);
        });
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropUnique(['type', 'country_id', 'months', 'max_items']);
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            // Échoue si une formule gratuite et une payante ont la même durée : à retirer d'abord au back-office.
            $table->unique(['type', 'country_id', 'months', 'max_items']);
        });
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropUnique(['type', 'country_id', 'months', 'max_items', 'price']);
        });
    }
};
