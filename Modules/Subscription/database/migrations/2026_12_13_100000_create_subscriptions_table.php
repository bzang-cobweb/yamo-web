<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les abonnements (décision 2026-12-03-abonnements) : chaque « Prolonger » d'une offre ou d'un partenaire, payé hors de
 * l'app et validé au back-office ; gratuit (montant 0), validé tout de suite. Une ligne garde la preuve : montant,
 * référence, moyen et référence du paiement, qui a validé et quand, la période obtenue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->morphs('subscribable');
            // Qui l'a demandé ; un compte supprimé laisse la ligne.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // La référence à mettre en motif du paiement (« STAY-4821 »).
            $table->string('reference', 20)->unique();
            $table->string('status', 20)->default('pending')->index();
            // La durée achetée, en jours, et son prix, dans la devise du pays de l'offre ou du partenaire.
            $table->unsignedSmallInteger('days');
            $table->unsignedInteger('amount')->default(0);
            $table->string('currency', 3)->nullable();
            // Le paiement, renseigné à la validation.
            $table->string('payment_method', 30)->nullable();
            $table->string('payment_reference', 100)->nullable();
            // La période obtenue, à la validation.
            $table->date('starts_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->text('refusal_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
