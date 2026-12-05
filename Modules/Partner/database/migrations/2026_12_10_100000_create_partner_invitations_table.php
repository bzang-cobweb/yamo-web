<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les invitations à rejoindre un partenaire (décision 2026-12-05-invitations-partenaire) : le contact saisi par
 * l'administrateur (e-mail, ou téléphone en E.164), le compte qui y répond une fois rattaché, le statut et l'expiration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_invitations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel', 10);
            $table->string('contact');
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->timestamp('expires_at');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['partner_id', 'status']);
            $table->index(['contact', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_invitations');
    }
};
