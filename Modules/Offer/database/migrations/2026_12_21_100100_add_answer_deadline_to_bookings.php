<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * L'échéance de réponse d'une réservation, fixée à son envoi d'après le délai du back-office, et le rappel envoyé à
 * l'hôte quand elle approche (décision 2026-12-10-delai-de-reponse). Vides pour les réservations d'avant : pas
 * d'échéance, seule leur date les fait expirer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('answer_due_at')->nullable()->after('answered_at');
            $table->timestamp('answer_reminded_at')->nullable()->after('answer_due_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['answer_due_at', 'answer_reminded_at']);
        });
    }
};
