<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La note qu'un propriétaire donne au membre après un séjour ou une visite terminé (décision 2026-12-07-noter-le-membre) :
 * une par demande.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            // Le propriétaire qui note, et le membre noté.
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('rating', 2, 1);
            $table->text('comment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_ratings');
    }
};
