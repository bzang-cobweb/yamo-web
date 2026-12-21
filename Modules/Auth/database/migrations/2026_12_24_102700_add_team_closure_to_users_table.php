<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un compte fermé par l'équipe (contrat 2026-12-21-mesures-d-un-signalement) : quand et par qui, pour refuser sa
 * récupération par le membre ; et les identifiants bloqués (e-mail, numéro), gardés en empreinte après la purge, pour
 * refuser une réinscription. Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::create('blocked_identifiers', function (Blueprint $table): void {
            $table->id();
            // L'empreinte de l'identifiant (HMAC-SHA256), jamais sa valeur.
            $table->string('hash', 64)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_identifiers');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('closed_by');
            $table->dropColumn('closed_at');
        });
    }
};
