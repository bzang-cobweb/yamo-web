<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les prix par période sont retirés (décision 2026-12-12-retrait-prix-par-periode) : leur table, inutilisée, est supprimée
 * à la demande de l'humain (décision 2026-12-12-suppression-table-offer-prices). Le retour arrière la recrée, vide.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('offer_prices');
    }

    public function down(): void
    {
        Schema::create('offer_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->decimal('price', 12, 2);
            $table->timestamps();

            $table->index(['offer_id', 'starts_on']);
        });
    }
};
