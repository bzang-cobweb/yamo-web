<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les conversations, séparées des notifications (chantier 2026-12-08-conversations, décisions
 * 2026-12-08-contrat-conversations et 2026-12-08-amendements-conversations) : une conversation par sujet et par sorte
 * (`topic`), ses participants avec leur lecture, ses messages et ses étapes, chacun une seule fois.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table): void {
            $table->id();
            // Les liens de l'app : /conversations/{uuid}.
            $table->uuid()->unique();
            // booking, offer_message, subscription, validation.
            $table->string('topic', 32);
            // La classe du sujet, comme les autres morphs du projet (médias, abonnements) : un morph map global les
            // casserait (décision 2026-12-08-conversations-sans-morph-map).
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            // Pour trier « Messages » sans max().
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
            // Une seule conversation par sujet et par sorte, deux premiers messages simultanés compris.
            $table->unique(['topic', 'subject_type', 'subject_id']);
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('conversation_participants', function (Blueprint $table): void {
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // member, owner, admin…
            $table->string('role', 32);
            $table->timestamp('last_read_at')->nullable();
            $table->unsignedInteger('unread_count')->default(0);
            $table->timestamps();
            $table->primary(['conversation_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('conversation_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            // L'auteur ; vide : système, ou compte supprimé.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // message | event (une étape : « Acceptée », « Modifiée »…).
            $table->string('type', 16)->default('message');
            // La clé de l'étape (accepted, refused, updated…) ; vide pour un message.
            $table->string('event', 48)->nullable();
            // Le texte : le message, ou le mot de l'étape.
            $table->text('body')->nullable();
            // Les détails de l'étape à son moment, en valeurs brutes.
            $table->json('data')->nullable();
            $table->timestamps();
            $table->index(['conversation_id', 'created_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_messages');
        Schema::dropIfExists('conversation_participants');
        Schema::dropIfExists('conversations');
    }
};
