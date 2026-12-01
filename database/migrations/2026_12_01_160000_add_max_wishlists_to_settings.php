<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le nombre maximal de listes de favoris nommées d'un membre, réglé dans le back-office (décision
 * 2026-12-01-limite-listes-reglage). Vide : 10.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('max_wishlists')->nullable()->after('default_role_id');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('max_wishlists');
        });
    }
};
