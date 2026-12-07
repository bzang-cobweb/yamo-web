<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * L'invitation du propriétaire à noter le membre, une fois un séjour terminé, envoyée une seule fois (décision
 * 2026-12-07-invitations-avis-sejour).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('rating_invited_at')->nullable()->after('review_invited_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('rating_invited_at');
        });
    }
};
