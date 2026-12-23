<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Les jours que l'équipe ajoute à un pack (contrat 2026-12-23-ajouter-des-jours-a-un-pack) : combien, pourquoi, par qui. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_pack_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_pack_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('days');
            $table->date('previous_end');
            $table->date('new_end');
            $table->text('reason');
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_pack_days');
    }
};
