<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La mise en avant d'un partenaire, par un abonnement « En vedette » (`partner_featured`), dans son pack d'une place, à
 * côté de son pack d'abonnement (contrat 2026-12-20-partenaire-en-vedette).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table): void {
            $table->foreignId('featured_pack_id')->nullable()->after('subscription_pack_id')->constrained('subscription_packs')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('featured_pack_id');
        });
    }
};
