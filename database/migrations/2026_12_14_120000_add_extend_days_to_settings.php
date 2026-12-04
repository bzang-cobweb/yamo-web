<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Combien de jours avant la fin d'affichage « Prolonger » apparaît (et le compte à rebours des pastilles commence), par
 * type (décision 2026-12-04-delai-prolonger-par-type) ; vide : 7.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->unsignedSmallInteger('offer_extend_days')->nullable()->after('partner_display_days');
            $table->unsignedSmallInteger('partner_extend_days')->nullable()->after('offer_extend_days');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn(['offer_extend_days', 'partner_extend_days']);
        });
    }
};
