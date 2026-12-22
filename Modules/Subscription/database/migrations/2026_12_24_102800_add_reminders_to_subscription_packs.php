<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les rappels d'un pack (contrat 2026-12-22-rappels-de-fin-de-pack) : la fin pour laquelle « Bientôt terminé » et « Se
 * termine aujourd'hui » sont partis, un seul envoi par fin, un nouveau après une prolongation ; et quand un premier achat impayé a été relancé.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_packs', function (Blueprint $table) {
            $table->date('ending_reminded_for')->nullable();
            $table->date('last_day_reminded_for')->nullable();
        });
        Schema::table('user_subscriptions', function (Blueprint $table) {
            $table->timestamp('payment_reminded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('user_subscriptions', function (Blueprint $table) {
            $table->dropColumn('payment_reminded_at');
        });
        Schema::table('subscription_packs', function (Blueprint $table) {
            $table->dropColumn(['ending_reminded_for', 'last_day_reminded_for']);
        });
    }
};
