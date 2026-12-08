<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * L'échange d'un visiteur avec le propriétaire d'une offre (« Envoyer un message ») : une ligne par offre et visiteur,
 * créée au premier message, sujet de sa conversation (chantier 2026-12-08-conversations).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('offer_id')->constrained()->cascadeOnDelete();
            // Le visiteur.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['offer_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_messages');
    }
};
