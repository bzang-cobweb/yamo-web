<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un avis par séjour, comme sur les plateformes de location (décision 2026-12-07-avis-par-sejour) : l'avis porte sa
 * réservation (`booking_id`, unique) ; plus d'unicité membre et logement. Les avis existants restent, sans réservation.
 * Supprimer la réservation garde l'avis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offer_reviews', function (Blueprint $table) {
            $table->foreignId('booking_id')->nullable()->unique()->after('user_id')->constrained()->nullOnDelete();
            // L'index unique servait aussi la clé étrangère `offer_id` : un index simple le remplace d'abord.
            $table->index('offer_id', 'offer_reviews_offer_id_index');
        });
        Schema::table('offer_reviews', function (Blueprint $table) {
            $table->dropUnique(['offer_id', 'user_id']);
        });
    }

    /** Refusé s'il y a deux avis d'un membre sur un même logement : l'unicité ne se remettrait pas. */
    public function down(): void
    {
        Schema::table('offer_reviews', function (Blueprint $table) {
            $table->unique(['offer_id', 'user_id']);
        });
        Schema::table('offer_reviews', function (Blueprint $table) {
            $table->dropIndex('offer_reviews_offer_id_index');
            $table->dropConstrainedForeignId('booking_id');
        });
    }
};
