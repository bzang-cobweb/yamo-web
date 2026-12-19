<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plus de date « En vedette jusqu'au » saisie à la main : un partenaire est en vedette par son abonnement « En vedette »
 * (« supprimer les colonnes des dates saisies à la main », contrat 2026-12-20-partenaire-en-vedette). Aucune reprise :
 * l'app n'est pas déployée. Le retour arrière recrée la colonne, vide.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table): void {
            $table->dropColumn('featured_until');
        });
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table): void {
            $table->date('featured_until')->nullable();
        });
    }
};
