<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Une formule « une seule fois par offre ou partenaire » (décision 2026-12-13-formule-une-seule-fois) : déjà prise et
 * validée pour une cible, elle ne lui est plus proposée. Décochée par défaut : les formules existantes ne changent pas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->boolean('once_per_target')->default(false)->after('active');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropColumn('once_per_target');
        });
    }
};
