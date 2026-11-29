<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Montrer les dates occupées sur le calendrier d'une demande (décision 2026-11-29-consentements) : oui par défaut.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->boolean('show_taken_dates')->default(true)->after('address_visibility');
        });
    }

    public function down(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->dropColumn('show_taken_dates');
        });
    }
};
