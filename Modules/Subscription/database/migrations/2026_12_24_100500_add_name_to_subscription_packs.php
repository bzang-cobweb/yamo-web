<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le nom qu'un compte donne à son pack (décision 2026-12-15-nom-du-pack) : 50 caractères au plus ; vide, « Pack 10 offres ».
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_packs', function (Blueprint $table): void {
            $table->string('name', 50)->nullable()->after('country_id');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_packs', function (Blueprint $table): void {
            $table->dropColumn('name');
        });
    }
};
