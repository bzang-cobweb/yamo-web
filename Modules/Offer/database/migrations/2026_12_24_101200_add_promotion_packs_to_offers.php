<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La mise en avant d'une offre, par packs (contrat 2026-12-18-mise-en-avant-par-packs) : son pack « À la une »
 * (`offer_featured`) et son pack « En vedette dans la région » (`offer_boosted`), à côté de son pack de publication.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offers', function (Blueprint $table): void {
            $table->foreignId('featured_pack_id')->nullable()->after('subscription_pack_id')->constrained('subscription_packs')->nullOnDelete();
            $table->foreignId('boosted_pack_id')->nullable()->after('featured_pack_id')->constrained('subscription_packs')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('offers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('boosted_pack_id');
            $table->dropConstrainedForeignId('featured_pack_id');
        });
    }
};
