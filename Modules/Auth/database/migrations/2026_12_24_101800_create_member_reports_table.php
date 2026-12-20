<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les signalements d'un membre par un autre, depuis sa page ou son panneau (« page profil membre ajouter lien
 * signaler », décision 2026-12-20-signaler-un-membre) : le motif, un message facultatif ; traité ou non par l'équipe.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reported_id')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 30);
            $table->text('message')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['reported_id', 'handled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_reports');
    }
};
