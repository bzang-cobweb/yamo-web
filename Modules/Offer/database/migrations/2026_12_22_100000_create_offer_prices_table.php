<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le prix d'une offre sur une période (décision 2026-12-11-prix-par-periode) : du premier au dernier jour compris, à la
 * place du prix de l'offre pour chacun de ces jours.
 */
return new class extends Migration
{
    public function up(): void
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

    public function down(): void
    {
        Schema::dropIfExists('offer_prices');
    }
};
