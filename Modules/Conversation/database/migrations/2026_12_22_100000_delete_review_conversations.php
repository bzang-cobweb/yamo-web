<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Les avis n'ont plus de conversation : ce sont des alertes, et ce qui reste à faire se calcule (contrat
 * 2026-12-09-avis-sans-conversation). Les conversations « review » partent, leurs participants et leurs messages avec
 * elles (clés en cascade). Le retour arrière ne les recrée pas : ce qu'elles disaient est sur la demande.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('conversations')->where('topic', 'review')->delete();
    }

    public function down(): void
    {
        // Rien à recréer.
    }
};
