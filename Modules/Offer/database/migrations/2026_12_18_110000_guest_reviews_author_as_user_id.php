<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La note d'un voyageur tient à son séjour : le voyageur noté se lit par `booking_id`, l'ancien `user_id` disparaît ;
 * `author_id` (le propriétaire qui note) devient `user_id`, l'auteur, comme dans `offer_reviews` (décision
 * 2026-12-08-avis-offre-par-sejour). Sans perte : le voyageur est celui du séjour.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Les clés portent encore le nom de `member_ratings` là où la table a été renommée.
        Schema::table('guest_reviews', function (Blueprint $table) {
            $table->dropForeign($this->foreignKey('user_id'));
            $table->dropForeign($this->foreignKey('author_id'));
        });
        Schema::table('guest_reviews', function (Blueprint $table) {
            $table->dropColumn('user_id');
        });
        Schema::table('guest_reviews', function (Blueprint $table) {
            $table->renameColumn('author_id', 'user_id');
        });
        Schema::table('guest_reviews', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    /** `author_id` revient, et le voyageur noté, repris du séjour. */
    public function down(): void
    {
        Schema::table('guest_reviews', function (Blueprint $table) {
            $table->dropForeign($this->foreignKey('user_id'));
        });
        Schema::table('guest_reviews', function (Blueprint $table) {
            $table->renameColumn('user_id', 'author_id');
        });
        Schema::table('guest_reviews', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('author_id');
        });
        DB::table('guest_reviews')->update([
            'user_id' => DB::raw('(select bookings.user_id from bookings where bookings.id = guest_reviews.booking_id)'),
        ]);
        Schema::table('guest_reviews', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('author_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    /**
     * Le nom de la clé étrangère de `$column`, quel qu'il soit ; SQLite n'en donne pas : la colonne suffit.
     *
     * @return string|list<string>
     */
    private function foreignKey(string $column): string|array
    {
        return collect(Schema::getForeignKeys('guest_reviews'))->first(fn (array $key): bool => $key['columns'] === [$column])['name'] ?? [$column];
    }
};
