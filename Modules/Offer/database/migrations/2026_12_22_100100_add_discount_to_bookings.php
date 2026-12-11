<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La réduction d'un séjour, figée à l'envoi comme son total (décision 2026-12-11-reductions-semaine-mois) : vide sans
 * réduction et pour les réservations d'avant.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('discount', 14, 2)->nullable()->after('total');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('discount');
        });
    }
};
