<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Le pays revient dans l'adresse et la région devient facultative (décision 2026-12-07-adresse-pays-region-facultative) :
 * une adresse de compte peut se passer de région ; celle d'une offre la garde, exigée par son formulaire. Chaque adresse
 * existante prend le pays de sa région. L'unicité : le pays, la région (vide ou non) et l'empreinte.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->foreignId('country_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });
        foreach (DB::table('regions')->get(['id', 'country_id']) as $region) {
            DB::table('addresses')->where('region_id', $region->id)->update(['country_id' => $region->country_id]);
        }

        // La clé étrangère d'abord : MariaDB garde l'index unique tant qu'elle s'en sert.
        Schema::table('addresses', function (Blueprint $table) {
            $table->dropForeign(['region_id']);
            $table->dropForeign(['country_id']);
        });
        Schema::table('addresses', function (Blueprint $table) {
            $table->dropUnique(['region_id', 'fingerprint']);
            $table->unsignedBigInteger('region_id')->nullable()->change();
            $table->unsignedBigInteger('country_id')->nullable(false)->change();
        });
        Schema::table('addresses', function (Blueprint $table) {
            $table->foreign('region_id')->references('id')->on('regions')->cascadeOnDelete();
            $table->foreign('country_id')->references('id')->on('countries')->cascadeOnDelete();
            $table->unique(['country_id', 'region_id', 'fingerprint']);
        });
    }

    /** Refusé s'il reste une adresse sans région : son pays serait perdu. */
    public function down(): void
    {
        $orphans = DB::table('addresses')->whereNull('region_id')->count();
        if ($orphans > 0) {
            throw new RuntimeException("{$orphans} adresse(s) sans région : leur donner une région avant d'enlever le pays des adresses.");
        }

        Schema::table('addresses', function (Blueprint $table) {
            $table->dropForeign(['region_id']);
            $table->dropForeign(['country_id']);
        });
        Schema::table('addresses', function (Blueprint $table) {
            $table->dropUnique(['country_id', 'region_id', 'fingerprint']);
            $table->dropColumn('country_id');
            $table->unsignedBigInteger('region_id')->nullable(false)->change();
        });
        Schema::table('addresses', function (Blueprint $table) {
            $table->foreign('region_id')->references('id')->on('regions')->cascadeOnDelete();
            $table->unique(['region_id', 'fingerprint']);
        });
    }
};
