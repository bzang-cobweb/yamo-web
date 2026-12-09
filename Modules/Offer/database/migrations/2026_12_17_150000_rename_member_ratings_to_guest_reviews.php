<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les notes d'un propriétaire à son voyageur (« guest ») : `member_ratings` devient `guest_reviews`, et
 * `bookings.rating_invited_at` devient `guest_review_invited_at` (décision 2026-12-07-guest-reviews). Sans perte de
 * données. Le renommage des notifications déjà enregistrées est retiré : la table `notifications` n'est plus reprise
 * (décision 2026-12-09-contrat-sans-notifications).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('member_ratings', 'guest_reviews');
        Schema::table('bookings', function (Blueprint $table) {
            $table->renameColumn('rating_invited_at', 'guest_review_invited_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->renameColumn('guest_review_invited_at', 'rating_invited_at');
        });
        Schema::rename('guest_reviews', 'member_ratings');
    }
};
