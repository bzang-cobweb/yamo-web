<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qui a annulé une réservation et pourquoi (`BookingCancellationEnum`), et si c'était tardif, dit au moment d'annuler (contrat
 * 2026-12-25-annulation-tardive). Les annulations déjà faites : raison inconnue, et jamais tardives, elles étaient alors bloquées.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('cancellation_reason', 32)->nullable()->after('cancelled_at');
            $table->boolean('cancelled_late')->default(false)->after('cancellation_reason');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn(['cancellation_reason', 'cancelled_late']);
        });
    }
};
