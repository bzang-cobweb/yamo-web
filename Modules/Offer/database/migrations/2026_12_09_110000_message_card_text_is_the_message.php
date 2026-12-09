<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Réécrivait des notifications enregistrées. Vidée : la table `notifications` est supprimée sans reprise de ses données
 * (décision 2026-12-09-contrat-sans-notifications, « truncate the old don't migrate it ») ; gardée pour que son nom
 * reste dans `migrations`.
 */
return new class extends Migration
{
    public function up(): void {}

    public function down(): void {}
};
