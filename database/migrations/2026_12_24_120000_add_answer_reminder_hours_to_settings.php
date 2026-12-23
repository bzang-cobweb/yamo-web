<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Combien d'heures après une demande sans réponse l'annonceur est rappelé (décision 2026-12-23-rappel-sans-reponse-72-heures). Vide : 72. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('answer_reminder_hours')->nullable()->after('cancel_notice_hours');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('answer_reminder_hours');
        });
    }
};
