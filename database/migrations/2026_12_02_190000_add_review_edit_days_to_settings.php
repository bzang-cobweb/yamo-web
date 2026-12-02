<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le nombre de jours pendant lesquels un avis reste modifiable après sa publication, réglé dans le back-office
 * (décision 2026-12-02-avis-modifiable-14-jours). Vide : 14.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('review_edit_days')->nullable()->after('max_wishlists');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('review_edit_days');
        });
    }
};
