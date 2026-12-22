<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Combien de jours avant la fin d'un pack « Bientôt terminé » part (contrat 2026-12-22-rappels-de-fin-de-pack). Vide : 3. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('pack_ending_days')->nullable()->after('partner_extend_days');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('pack_ending_days');
        });
    }
};
