<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plus de notifications en base (décision 2026-12-09-contrat-sans-notifications) : les messages et les étapes vivent dans
 * les conversations, les alertes partent par e-mail et SMS. La table est supprimée sans reprise ; le retour arrière la
 * recrée, vide, telle qu'elle était.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('notifications');
    }

    public function down(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('thread', 64)->nullable()->index();
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }
};
