<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Partner\Models\Partner;

/**
 * Une conversation de groupe, quel que soit son nombre de participants : toutes celles d'un partenaire (sa validation, son
 * abonnement). Sa carte dans « Messages » porte le partenaire, pas l'auteur du dernier message (décision
 * 2026-12-09-conversation-groupe).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->boolean('is_group')->default(false)->after('subject_id');
        });
        DB::table('conversations')->where('subject_type', (new Partner)->getMorphClass())->update(['is_group' => true]);
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropColumn('is_group');
        });
    }
};
