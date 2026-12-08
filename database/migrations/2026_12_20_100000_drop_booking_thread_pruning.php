<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le fil d'une demande close n'est plus supprimé : sa conversation vit tant que la demande existe (contrat
 * 2026-12-08-conversations, question 2 ; décision 2026-12-08-conversations-nettoyage). Les deux délais du back-office et
 * la marque `bookings.thread_pruned_at` disparaissent ; le retour arrière les remet vides.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn(['closed_thread_days', 'completed_thread_days']);
        });
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn('thread_pruned_at');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->unsignedSmallInteger('closed_thread_days')->nullable()->after('cancel_notice_hours');
            $table->unsignedSmallInteger('completed_thread_days')->nullable()->after('closed_thread_days');
        });
        Schema::table('bookings', function (Blueprint $table): void {
            $table->timestamp('thread_pruned_at')->nullable()->after('guest_review_invited_at');
        });
    }
};
