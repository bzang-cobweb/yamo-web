<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le pack d'un partenaire (décision 2026-12-16-pack-partenaire) : un pack à lui, d'une place, créé à son premier
 * abonnement et prolongé ensuite ; il en recopie les dates, comme une offre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table): void {
            $table->foreignId('subscription_pack_id')->nullable()->after('expires_at')->constrained('subscription_packs')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('subscription_pack_id');
        });
    }
};
