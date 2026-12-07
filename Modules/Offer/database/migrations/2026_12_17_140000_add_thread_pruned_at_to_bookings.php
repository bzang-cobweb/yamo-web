<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le fil d'une demande close supprimé, une fois son délai passé (décision 2026-12-07-fil-demande-supprime-apres-cloture) :
 * la date, pour ne la traiter qu'une fois.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('thread_pruned_at')->nullable()->after('rating_invited_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('thread_pruned_at');
        });
    }
};
