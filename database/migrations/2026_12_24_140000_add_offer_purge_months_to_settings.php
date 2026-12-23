<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Après combien de mois une annonce supprimée est effacée pour de bon (contrat 2026-12-23-supprimer-ou-archiver-une-annonce). Vide : 12. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('offer_purge_months')->nullable()->after('offer_extend_days');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('offer_purge_months');
        });
    }
};
