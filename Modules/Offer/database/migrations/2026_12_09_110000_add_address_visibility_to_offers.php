<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Quand l'adresse d'un logement est montrée (décision 2026-11-29-consentements) : `always` (sur la fiche), `accepted`
 * (seulement dans une demande acceptée, le défaut) ou `never`. `show_address` en découle (vrai sauf `never`). Les offres
 * existantes gardent leur réglage : montrée → `always`, masquée → `never`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->string('address_visibility', 10)->default('accepted')->after('show_address');
        });

        DB::table('offers')->where('show_address', true)->update(['address_visibility' => 'always']);
        DB::table('offers')->where('show_address', false)->update(['address_visibility' => 'never']);
    }

    public function down(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->dropColumn('address_visibility');
        });
    }
};
