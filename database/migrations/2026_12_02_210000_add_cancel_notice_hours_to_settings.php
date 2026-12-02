<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le délai, en heures avant l'arrivée, en deçà duquel un membre ne peut plus annuler une demande acceptée, réglé dans
 * le back-office (décision 2026-12-02-annulation-48-heures). Vide : 48.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('cancel_notice_hours')->nullable()->after('review_edit_days');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('cancel_notice_hours');
        });
    }
};
