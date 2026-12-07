<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Les notes d'un propriétaire à son voyageur (« guest ») : `member_ratings` devient `guest_reviews`, et
 * `bookings.rating_invited_at` devient `guest_review_invited_at` (décision 2026-12-07-guest-reviews). Les notifications
 * déjà enregistrées prennent le nom de leurs nouvelles classes. Sans perte de données.
 */
return new class extends Migration
{
    /** @var array<string, string> */
    private const TYPES = [
        'Modules\\Offer\\Notifications\\MemberRatingInvitation' => 'Modules\\Offer\\Notifications\\GuestReviewInvitation',
        'Modules\\Offer\\Notifications\\MemberRated' => 'Modules\\Offer\\Notifications\\GuestReviewed',
    ];

    public function up(): void
    {
        Schema::rename('member_ratings', 'guest_reviews');
        Schema::table('bookings', function (Blueprint $table) {
            $table->renameColumn('rating_invited_at', 'guest_review_invited_at');
        });
        foreach (self::TYPES as $old => $new) {
            DB::table('notifications')->where('type', $old)->update(['type' => $new]);
        }
    }

    public function down(): void
    {
        foreach (self::TYPES as $old => $new) {
            DB::table('notifications')->where('type', $new)->update(['type' => $old]);
        }
        Schema::table('bookings', function (Blueprint $table) {
            $table->renameColumn('guest_review_invited_at', 'rating_invited_at');
        });
        Schema::rename('guest_reviews', 'member_ratings');
    }
};
