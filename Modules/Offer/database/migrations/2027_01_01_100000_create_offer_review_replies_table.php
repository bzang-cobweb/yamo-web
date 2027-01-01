<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La réponse publique d'un annonceur sous l'avis d'un client (contrat 2026-12-29-repondre-publiquement-a-un-avis) : une par avis,
 * supprimée avec lui. Supprimée par son auteur, sa ligne reste sans texte : le client n'est prévenu qu'une fois. Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_review_replies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('offer_review_id')->unique()->constrained('offer_reviews')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('comment')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->foreignId('removed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('removal_reason', 30)->nullable();
            $table->text('removal_note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_review_replies');
    }
};
