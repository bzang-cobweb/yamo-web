<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Un avis tient à son séjour : l'offre se lit par `booking_id`, `offer_id` disparaît (décision
 * 2026-12-08-avis-offre-par-sejour). Un avis d'avant les séjours (sans `booking_id`) est rattaché au dernier séjour
 * terminé de son auteur sur l'offre qui n'a pas encore d'avis ; sans séjour, il est supprimé, et la note de son offre
 * recalculée. Supprimer un séjour supprime son avis.
 */
return new class extends Migration
{
    public function up(): void
    {
        $touched = [];
        foreach (DB::table('offer_reviews')->whereNull('booking_id')->orderBy('id')->get(['id', 'offer_id', 'user_id']) as $review) {
            $stay = DB::table('bookings')
                ->where('offer_id', $review->offer_id)
                ->where('user_id', $review->user_id)
                ->where('type', 'stay')
                ->where(fn ($done) => $done->where('status', 'completed')
                    ->orWhere(fn ($accepted) => $accepted->where('status', 'accepted')->whereDate('check_out', '<', now()->toDateString())))
                ->whereNotIn('id', DB::table('offer_reviews')->whereNotNull('booking_id')->select('booking_id'))
                ->orderByDesc('check_in')->orderByDesc('id')
                ->value('id');
            if ($stay !== null) {
                DB::table('offer_reviews')->where('id', $review->id)->update(['booking_id' => $stay]);

                continue;
            }
            DB::table('offer_reviews')->where('id', $review->id)->delete();
            $touched[$review->offer_id] = true;
        }
        // Les notes enregistrées sur les offres se recalculent, même celles qui s'étaient écartées.
        foreach ([...array_keys($touched), ...DB::table('offers')->where('reviews_count', '>', 0)->pluck('id')->all()] as $offer) {
            $reviews = DB::table('offer_reviews')->where('offer_id', $offer);
            $count = (clone $reviews)->count();
            DB::table('offers')->where('id', $offer)->update([
                'reviews_count' => $count,
                'reviews_avg_rating' => $count === 0 ? null : round((float) (clone $reviews)->avg('rating'), 2),
            ]);
        }

        Schema::table('offer_reviews', function (Blueprint $table) {
            $table->dropForeign(['booking_id']);
        });
        Schema::table('offer_reviews', function (Blueprint $table) {
            $table->unsignedBigInteger('booking_id')->nullable(false)->change();
            $table->foreign('booking_id')->references('id')->on('bookings')->cascadeOnDelete();
        });
        Schema::table('offer_reviews', function (Blueprint $table) {
            $table->dropForeign(['offer_id']);
        });
        Schema::table('offer_reviews', function (Blueprint $table) {
            $table->dropIndex('offer_reviews_offer_id_index');
            $table->dropIndex(['offer_id', 'id']);
        });
        Schema::table('offer_reviews', function (Blueprint $table) {
            $table->dropColumn('offer_id');
        });
    }

    /** `offer_id` revient, repris du séjour ; les avis supprimés ne reviennent pas. */
    public function down(): void
    {
        Schema::table('offer_reviews', function (Blueprint $table) {
            $table->foreignId('offer_id')->nullable()->after('id');
        });
        DB::table('offer_reviews')->update([
            'offer_id' => DB::raw('(select bookings.offer_id from bookings where bookings.id = offer_reviews.booking_id)'),
        ]);
        Schema::table('offer_reviews', function (Blueprint $table) {
            $table->unsignedBigInteger('offer_id')->nullable(false)->change();
            $table->foreign('offer_id')->references('id')->on('offers')->cascadeOnDelete();
            $table->index('offer_id', 'offer_reviews_offer_id_index');
            $table->index(['offer_id', 'id']);
            $table->dropForeign(['booking_id']);
        });
        Schema::table('offer_reviews', function (Blueprint $table) {
            $table->unsignedBigInteger('booking_id')->nullable()->change();
            $table->foreign('booking_id')->references('id')->on('bookings')->nullOnDelete();
        });
    }
};
