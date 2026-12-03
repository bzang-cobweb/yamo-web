<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plus de paiement des partenaires (décision 2026-12-03-sans-paiement-partenaires) : leur période d'affichage suffit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn('partner_payment_required');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->boolean('partner_payment_required')->default(false)->after('payment_required');
        });
    }
};
