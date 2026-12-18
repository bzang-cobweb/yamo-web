<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les dates du pack font foi (contrat 2026-12-18-mise-en-avant-par-packs) : plus de « En vedette jusqu'au » ni de « En
 * vedette dans la région jusqu'au » sur une offre. L'app n'étant pas déployée, les dates posées sont perdues sans
 * reprise ; le retour arrière recrée les colonnes, vides.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['offers_featured_until_index', 'offers_boosted_until_index'] as $index) {
            if (Schema::hasIndex('offers', $index)) {
                Schema::table('offers', fn (Blueprint $table) => $table->dropIndex($index));
            }
        }
        Schema::table('offers', function (Blueprint $table): void {
            $table->dropColumn(['featured_until', 'boosted_until']);
        });
    }

    public function down(): void
    {
        Schema::table('offers', function (Blueprint $table): void {
            $table->date('featured_until')->nullable()->index();
            $table->date('boosted_until')->nullable()->index();
        });
    }
};
