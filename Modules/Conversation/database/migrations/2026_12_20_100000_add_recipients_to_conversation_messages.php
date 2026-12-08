<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les destinataires d'un message ou d'une étape, quand ce ne sont pas tous les autres participants (amendement D) :
 * `conversations:recount` recalcule les non lues sans les deviner (décision 2026-12-08-conversations-nettoyage).
 * Vide : tous les autres participants.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversation_messages', function (Blueprint $table): void {
            $table->json('recipients')->nullable()->after('data');
        });
    }

    public function down(): void
    {
        Schema::table('conversation_messages', function (Blueprint $table): void {
            $table->dropColumn('recipients');
        });
    }
};
