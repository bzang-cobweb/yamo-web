<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Le score d'une annonce dans l'ordre des locations meublées, en millièmes (contrat 2026-12-26-ordre-des-annonces-par-note), et l'index qui
 * trie dessus. Les annonces existantes reçoivent le leur, avec les nombres du jour de cette migration ; les modifier plus tard :
 * `review:refresh-summaries --all`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->unsignedSmallInteger('rank_score')->default(4000);
            $table->index(['country_id', 'status', 'rank_score', 'id']);
        });

        $new = now()->subDays(30)->toDateTimeString();
        DB::table('offers')->whereNotNull('published_at')->select(['id', 'published_at', 'reviews_avg_rating', 'reviews_count'])->orderBy('id')
            ->each(function (object $offer) use ($new): void {
                $count = (int) $offer->reviews_count;
                $score = $count < 3 || $offer->reviews_avg_rating === null ? 4.0 : (20 + $count * (float) $offer->reviews_avg_rating) / (5 + $count);
                DB::table('offers')->where('id', $offer->id)->update(['rank_score' => (int) round(($score + ($offer->published_at > $new ? 0.3 : 0)) * 1000)]);
            });
    }

    public function down(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->dropIndex(['country_id', 'status', 'rank_score', 'id']);
            $table->dropColumn('rank_score');
        });
    }
};
