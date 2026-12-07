<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les délais de conservation du fil d'une demande close, réglés dans « Application » (décision
 * 2026-12-07-fil-demande-supprime-apres-cloture) : refusée, annulée ou expirée ; terminée. Vides : 30 et 90 jours.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('closed_thread_days')->nullable()->after('cancel_notice_hours');
            $table->unsignedSmallInteger('completed_thread_days')->nullable()->after('closed_thread_days');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['closed_thread_days', 'completed_thread_days']);
        });
    }
};
