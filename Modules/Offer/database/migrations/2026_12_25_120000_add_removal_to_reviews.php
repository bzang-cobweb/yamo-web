<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un avis retiré par l'équipe reste enregistré, avec qui, quand et pourquoi (contrat 2026-12-25-moderation-et-delai-des-avis) ;
 * le séjour en cause sur la mesure qui prévient son auteur ; le rappel avant la date limite, envoyé une fois. Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['offer_reviews', 'guest_reviews'] as $reviews) {
            Schema::table($reviews, function (Blueprint $table): void {
                $table->timestamp('removed_at')->nullable();
                $table->foreignId('removed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('removal_reason', 30)->nullable();
                $table->text('removal_note')->nullable();
            });
        }
        Schema::table('member_measures', function (Blueprint $table): void {
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
        });
        Schema::table('bookings', function (Blueprint $table): void {
            $table->timestamp('review_reminded_at')->nullable();
            $table->timestamp('guest_review_reminded_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['offer_reviews', 'guest_reviews'] as $reviews) {
            Schema::table($reviews, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('removed_by');
                $table->dropColumn(['removed_at', 'removal_reason', 'removal_note']);
            });
        }
        Schema::table('member_measures', fn (Blueprint $table) => $table->dropConstrainedForeignId('booking_id'));
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['review_reminded_at', 'guest_review_reminded_at']));
    }
};
