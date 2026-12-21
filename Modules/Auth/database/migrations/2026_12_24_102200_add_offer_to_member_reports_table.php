<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Signaler une annonce (contrat 2026-12-21-signaler-une-annonce) : l'annonce signalée, sur le signalement de son
 * annonceur ; vide pour un signalement de membre. Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_reports', function (Blueprint $table): void {
            $table->foreignId('offer_id')->nullable()->after('reported_id')->constrained('offers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('member_reports', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('offer_id');
        });
    }
};
