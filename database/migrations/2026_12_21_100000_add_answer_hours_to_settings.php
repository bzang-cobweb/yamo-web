<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le délai, en heures, laissé à l'hôte pour répondre à une réservation, réglé dans le back-office (décision
 * 2026-12-10-delai-de-reponse). Vide : 48 ; 0 : pas de délai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('answer_hours')->nullable()->after('cancel_notice_hours');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('answer_hours');
        });
    }
};
