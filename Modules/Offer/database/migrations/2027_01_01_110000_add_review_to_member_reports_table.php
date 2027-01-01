<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Signaler un avis, ou la réponse d'un annonceur (contrat 2027-01-01-signaler-un-avis) : lequel, son séjour, et la copie de ce
 * qui a été signalé, qui reste si l'avis change ou disparaît (pas de clé étrangère sur l'avis, pour garder sa sorte). Vides pour les
 * autres signalements. Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_reports', function (Blueprint $table): void {
            $table->string('review_type', 20)->nullable()->after('offer_id');
            $table->unsignedBigInteger('review_id')->nullable()->after('review_type');
            $table->foreignId('booking_id')->nullable()->after('review_id')->constrained('bookings')->nullOnDelete();
            $table->decimal('review_rating', 2, 1)->nullable()->after('booking_id');
            $table->text('review_text')->nullable()->after('review_rating');
            $table->index(['review_type', 'review_id']);
        });
    }

    public function down(): void
    {
        Schema::table('member_reports', function (Blueprint $table): void {
            $table->dropIndex(['review_type', 'review_id']);
            $table->dropConstrainedForeignId('booking_id');
            $table->dropColumn(['review_type', 'review_id', 'review_rating', 'review_text']);
        });
    }
};
